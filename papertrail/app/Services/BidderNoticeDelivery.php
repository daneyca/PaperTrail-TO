<?php

namespace App\Services;

use App\Models\BidderDecisionNotice;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class BidderNoticeDelivery
{
    public function available(string $channel): bool
    {
        if ($channel === 'sms') {
            return filled(config('services.semaphore.key'));
        }

        return config('papertrail.email_notifications_enabled', true)
            && $this->externalMailer(config('mail.default'));
    }

    private function externalMailer(string $name): bool
    {
        $mailer = config("mail.mailers.{$name}", []);
        $transport = $mailer['transport'] ?? null;
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            // A log fallback can accept a message without ever contacting a mail service.
            $members = collect($mailer['mailers'] ?? []);
            return $members->isNotEmpty() && $members->every(fn ($member) => $this->externalMailer($member));
        }

        return $transport && ! in_array($transport, ['log', 'array'], true);
    }

    public function send(BidderDecisionNotice $notice): array
    {
        if (! $this->available($notice->channel)) {
            return ['status' => 'unavailable'];
        }

        $supplier = $notice->supplier;
        $record = $supplier->record;
        if ($notice->channel === 'email') {
            $body = "Dear {$supplier->supplier_name},\n\nThe Tomas Oppus BAC recorded your bid for {$record->project_title} ({$record->reference_number}) as {$notice->decision} after post-qualification.\n\nFor the official notice or any questions, please contact the BAC Secretariat.";
            $sent = Mail::raw($body, function (Message $mail) use ($notice) {
                $mail->to($notice->recipient)->subject('BAC post-qualification decision');
            });

            return $sent
                ? ['status' => 'accepted', 'provider_reference' => $sent->getMessageId()]
                : ['status' => 'failed'];
        }

        if (! preg_match('/^\+639[0-9]{9}$/D', $notice->recipient)) {
            return ['status' => 'failed'];
        }
        $params = [
            'apikey' => config('services.semaphore.key'),
            'number' => substr($notice->recipient, 1),
            'message' => "Tomas Oppus BAC recorded your bid for {$record->reference_number} as {$notice->decision} after post-qualification. Contact the BAC Secretariat for the official notice.",
        ];
        if (filled($sender = config('services.semaphore.sender_name'))) {
            $params['sendername'] = $sender;
        }
        $response = Http::asForm()->withoutRedirecting()->connectTimeout(3)->timeout(10)
            ->post('https://api.semaphore.co/api/v4/messages', $params);
        $status = strtolower((string) $response->json('0.status'));
        $id = $response->json('0.message_id');
        if ($response->successful() && filled($id) && in_array($status, ['queued', 'pending', 'sent'], true)) {
            return ['status' => 'accepted', 'provider_reference' => (string) $id];
        }
        if ($response->clientError() || in_array($status, ['failed', 'refunded'], true)) {
            return ['status' => 'failed'];
        }

        return ['status' => 'unconfirmed'];
    }
}
