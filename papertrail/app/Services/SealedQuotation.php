<?php

namespace App\Services;

use App\Models\Rfq;
use App\Models\RfqSupplierQuotation;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use OpenSSLAsymmetricKey;

final class SealedQuotation
{
    public function publicKey(string $spki): OpenSSLAsymmetricKey
    {
        $der = base64_decode($spki, true);
        $key = $der ? @openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n".chunk_split($spki, 64, "\n").'-----END PUBLIC KEY-----') : false;
        if (! $key || (openssl_pkey_get_details($key)['ec']['curve_name'] ?? '') !== 'prime256v1') {
            throw ValidationException::withMessages(['public_key' => 'Use the P-256 key generated for this RFQ.']);
        }

        return $key;
    }

    private function context(Rfq $rfq, RfqSupplierQuotation $quote): string
    {
        return implode('|', ['PaperTrail-RFQ-v1', $rfq->id, $quote->quotation_uuid, $quote->supplier_name,
            $rfq->opening_chair_id, $rfq->opening_at->timestamp, hash('sha256', $rfq->opening_public_key),
            RfqSupplierQuotation::hashSnapshot($quote->issued_snapshot)]);
    }

    public function seal(Rfq $rfq, RfqSupplierQuotation $quote, array $fields): array
    {
        abort_unless($rfq->opening_public_key && $rfq->opening_at?->isFuture() && $rfq->opening_chair_id
            && $quote->rfq_id == $rfq->id && $quote->expires_at->lt($rfq->opening_at), 409, 'No active sealed submission window. Contact the BAC.');
        $options = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
        $bundled = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (is_file($bundled)) {
            $options['config'] = $bundled;
        }
        $ephemeral = openssl_pkey_new($options);
        throw_unless($ephemeral, new \RuntimeException('Cannot generate the encryption key.'));
        $secret = openssl_pkey_derive($this->publicKey($rfq->opening_public_key), $ephemeral);
        throw_unless($secret !== false, new \RuntimeException('Cannot establish the encryption key.'));
        $context = $this->context($rfq, $quote);
        $salt = random_bytes(32);
        $key = hash_hkdf('sha256', $secret, 32, $context, $salt);
        $iv = random_bytes(12);
        $cipher = openssl_encrypt(json_encode($fields, JSON_THROW_ON_ERROR), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $context);
        throw_unless($cipher !== false, new \RuntimeException('Cannot seal the quotation.'));

        return ['peer' => openssl_pkey_get_details($ephemeral)['key'], 'salt' => base64_encode($salt),
            'iv' => base64_encode($iv), 'tag' => base64_encode($tag), 'cipher' => base64_encode($cipher)];
    }

    public function authorizeOpening(User $chair, Rfq $rfq, RfqSupplierQuotation $quote): void
    {
        abort_unless($chair->status === User::STATUS_ACTIVE && $chair->hasRole(User::ROLE_BAC_CHAIR)
            && (int) $rfq->opening_chair_id === (int) $chair->id && $quote->rfq_id == $rfq->id, 403);
        abort_unless($rfq->isControlled() && $quote->status === 'sealed' && $quote->sealed_response
            && ! $quote->opened_at && $rfq->opening_at?->lte(now()) && $quote->expires_at->isPast(), 409, 'Quotation unavailable or opening time has not arrived.');
        $posting = app(SvpTimelineReview::class)->posting($rfq);
        abort_if($posting && (! $posting->closing_at || $posting->closing_at->gte(now())), 409, 'The recorded posting is still open.');
    }

    // The browser receives only public derivation parameters. No private key is sent to Laravel.
    public function challenge(User $chair, Rfq $rfq, RfqSupplierQuotation $quote): array
    {
        $this->authorizeOpening($chair, $rfq, $quote);

        return ['peer' => $quote->sealed_response['peer'], 'salt' => $quote->sealed_response['salt'], 'context' => $this->context($rfq, $quote)];
    }

    public function open(User $chair, Rfq $rfq, RfqSupplierQuotation $quote, string $release): void
    {
        $this->authorizeOpening($chair, $rfq, $quote);
        $box = $quote->sealed_response;
        $key = base64_decode($release, true);
        $tag = base64_decode($box['tag'], true);
        $iv = base64_decode($box['iv'], true);
        abort_unless(strlen($key) === 32 && strlen($tag) === 16 && strlen($iv) === 12, 422);
        $plain = openssl_decrypt(base64_decode($box['cipher'], true), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $this->context($rfq, $quote));
        abort_if($plain === false, 422, 'Wrong opening key or damaged quotation.');
        $fields = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        $quote->fill($fields);
        abort_unless($quote->responseIsIntact(), 409, 'Quotation integrity check failed.');
        $quote->forceFill(['status' => 'submitted', 'opened_at' => now(), 'opened_by' => $chair->id, 'sealed_response' => null])->save();
    }
}
