<?php

namespace App\Services;

use App\Models\{DocumentAttachment, PhilgepsPosting, Rfq};
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

final class SvpTimelineReview
{
    private const TZ = 'Asia/Manila';

    public function posting(?Rfq $rfq): ?PhilgepsPosting
    {
        return $rfq?->exists ? PhilgepsPosting::where('related_document_type', Rfq::class)
            ->where('related_document_id', $rfq->id)->where('status', PhilgepsPosting::STATUS_POSTED)
            ->orderByDesc('closing_at')->first() : null;
    }

    // GPPB Circular 01-2025 section 5.1. The BAC identifies the basis for unpublished cases.
    public function checkNotice(Rfq $rfq, string $start, string $closing): void
    {
        $today = CarbonImmutable::today(self::TZ);
        $first = CarbonImmutable::parse($start, self::TZ);
        $last = CarbonImmutable::parse($closing, self::TZ);
        if ($first->gt($today)) {
            throw ValidationException::withMessages(['posting_date' => 'Future notices must remain Pending Posting.']);
        }
        if ($rfq->abc_amount > ($start < '2025-02-25' ? 50000 : 200000) && $last->lt($first->addDays(2))) {
            throw ValidationException::withMessages(['closing_at' => 'Allow at least three calendar dates for SVP posting. Earliest closing date is '.$first->addDays(2)->toDateString().'.']);
        }
    }

    public function review(?Rfq $rfq, array $data, bool $submit, ?string $abstractDate): ?array
    {
        if (!$rfq) {
            return null;
        }
        $fields = validator($data, [
            'law' => ['nullable', 'in:9184,12009'],
            'invited' => ['nullable', 'integer', 'min:0'],
            'received' => ['nullable', 'integer', 'min:0'],
            'deadline' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'published' => ['nullable', 'date_format:Y-m-d'],
            'evidence' => ['nullable', 'string', 'max:250'],
            'channels' => ['nullable', 'boolean'],
        ])->validate();
        if (!$submit) {
            return $fields;
        }
        $errors = [];
        $law = (string) ($fields['law'] ?? '');
        $posted = $this->posting($rfq);
        $start = $posted?->posting_date?->toDateString() ?? ($fields['published'] ?? null);
        $deadline = $fields['deadline'] ?? null;
        $now = CarbonImmutable::now(self::TZ);
        $close = $deadline ? CarbonImmutable::parse($deadline, self::TZ) : null;
        if (!$law || !$rfq->abc_amount || $rfq->abc_amount <= 0) {
            $errors[] = 'Confirm the governing rules and check the approved budget on the source RFQ.';
        }
        if ($start && $law && ($start < '2025-02-25' ? '9184' : '12009') !== $law) {
            $errors[] = 'The publication date conflicts with the selected rules. Review GPPB Circular 01-2025 §5.1.';
        }
        if (!$close || $close->gte($now)) {
            $errors[] = 'Submit the Abstract only after the final quotation deadline in Philippine time.';
        }
        if (!$abstractDate || $abstractDate > $now->toDateString()) {
            $errors[] = 'Enter the actual Abstract date. It cannot be in the future.';
        } elseif ($close && $abstractDate < $close->toDateString()) {
            $errors[] = 'The Abstract date precedes the quotation deadline.';
        }
        if ($posted && (!$posted->closing_at || !$close || $close->lt($posted->closing_at))) {
            $errors[] = 'Use the recorded PhilGEPS deadline or a documented later extension.';
        }
        if ($start && $close && $start > $close->toDateString()) {
            $errors[] = 'The quotation deadline precedes publication.';
        }
        if (($fields['invited'] ?? 0) < 3 || ($fields['received'] ?? 0) < 1) {
            $errors[] = 'Record at least three qualified recipients and at least one quotation received. Three responses are not required.';
        }
        if (blank($fields['evidence'] ?? null)) {
            $errors[] = 'Identify the supporting solicitation and receipt records, including any extension.';
        }
        if ($law && $rfq->abc_amount > ($law === '9184' ? 50000 : 200000)) {
            $verifiedFile = $posted?->attachments()->where('status', DocumentAttachment::STATUS_ACTIVE)
                ->get()->contains(function (DocumentAttachment $file) {
                    if ($file->disk !== 'local' || !$file->file_path || !$file->file_hash) {
                        return false;
                    }
                    $path = Storage::disk('local')->path($file->file_path);
                    return is_file($path) && is_readable($path) && filesize($path) > 0
                        && hash_equals($file->file_hash, (string) hash_file('sha256', $path));
                });
            if (!$posted || !$start || !$posted->closing_at || blank($posted->philgeps_reference_number) || !$verifiedFile) {
                $errors[] = 'Link a Posted record with reference, dates and active proof to this RFQ in PhilGEPS Monitoring.';
            } elseif ($posted->closing_at->copy()->setTimezone(self::TZ)->toDateString() < CarbonImmutable::parse($start, self::TZ)->addDays(2)->toDateString()) {
                $errors[] = 'The recorded posting window must cover at least three calendar dates. Review the official notice.';
            }
            if (empty($fields['channels'])) {
                $errors[] = 'Check the required posting channels and confirm the full three-day posting period.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages(['svp_review' => $errors]);
        }

        return array_merge($fields, [
            'published' => $start, 'posting_id' => $posted?->id, 'rfq_id' => $rfq->id,
            'abc' => $rfq->abc_amount, 'checked_at' => $now->toIso8601String(),
        ]);
    }
}
