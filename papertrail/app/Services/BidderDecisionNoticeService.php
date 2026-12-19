<?php

namespace App\Services;

use App\Jobs\SendBidderDecisionNotice;
use App\Models\BidderDecisionNotice;
use App\Models\CompetitiveBiddingRecord;
use App\Models\CompetitiveBiddingSupplier;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class BidderDecisionNoticeService
{
    public function __construct(private readonly BidderNoticeDelivery $delivery)
    {
    }

    public function saveDecision(CompetitiveBiddingRecord $record, int $supplierId, array $values, User $actor): void
    {
        DB::transaction(function () use ($record, $supplierId, $values, $actor) {
            $supplier = $record->suppliers()->whereKey($supplierId)->lockForUpdate()->firstOrFail();
            $this->checkRevision($supplier, $values['expected_revision'] ?? null);
            unset($values['expected_revision']);
            $old = $supplier->only(['review_status', 'decision_remarks']);
            $supplier->fill($values);

            // Awarding a qualified bidder advances the same result. A new review or
            // changed qualification decision supersedes its outstanding notices.
            $advancingToAward = $old['review_status'] === CompetitiveBiddingSupplier::STATUS_QUALIFIED
                && $supplier->review_status === CompetitiveBiddingSupplier::STATUS_AWARDED;
            $newRevision = $supplier->isDirty('review_status') && ! $advancingToAward;
            if ($newRevision) {
                $supplier->decisionNotices()->where('revision', $supplier->decision_revision)
                    ->where('status', 'queued')->update(['status' => 'superseded']);
                $supplier->decision_revision++;
            }
            $supplier->save();

            $this->prepareNotices($supplier, $actor, $newRevision && $supplier->hasPostQualificationDecision());

            AuditLogger::log('Competitive Bidding Supporting Documents', 'Supplier Review Updated',
                'BACSEC-001 updated the supplier review decision.', $supplier, $old,
                $supplier->only(['review_status', 'decision_remarks']));
        }, 3);
    }

    public function retry(CompetitiveBiddingRecord $record, int $supplierId, int $revision, User $actor): void
    {
        DB::transaction(function () use ($record, $supplierId, $revision, $actor) {
            $supplier = $record->suppliers()->whereKey($supplierId)->lockForUpdate()->firstOrFail();
            $this->checkRevision($supplier, $revision);
            $hasDecision = $supplier->hasPostQualificationDecision();
            if (! $hasDecision && ! $supplier->currentDecisionNotices()->exists()) {
                throw ValidationException::withMessages(['review_status' => 'Save a final post-qualification decision first.']);
            }
            $this->prepareNotices($supplier, $actor, $hasDecision, true);
        }, 3);
    }

    private function checkRevision(CompetitiveBiddingSupplier $supplier, mixed $expected): void
    {
        if ($expected !== null && (int) $expected !== $supplier->decision_revision) {
            throw ValidationException::withMessages(['review_status' => 'The decision has changed. Refresh the page and review the current result.']);
        }
    }

    private function prepareNotices(CompetitiveBiddingSupplier $supplier, User $actor, bool $create, bool $retry = false): void
    {
        $notices = $supplier->decisionNotices()->where('revision', $supplier->decision_revision)
            ->lockForUpdate()->get()->keyBy('channel');
        foreach (['email' => $supplier->email, 'sms' => $supplier->mobile_number] as $channel => $recipient) {
            $notice = $notices->get($channel);
            if (! $notice) {
                if (! $create) {
                    continue;
                }
                $notice = $supplier->decisionNotices()->make([
                    'revision' => $supplier->decision_revision, 'decision' => $supplier->review_status,
                    'channel' => $channel, 'recorded_by_user_id' => $actor->id,
                ]);
            } elseif (! $this->canPrepare($notice, $recipient, $retry)) {
                continue;
            }

            $notice->recipient = $recipient;
            $notice->status = match (true) {
                blank($recipient) => 'missing_contact',
                ! $this->delivery->available($channel) => 'unavailable',
                default => 'queued',
            };
            if ($notice->status === 'queued') {
                $notice->attempt = ($notice->attempt ?? 0) + 1;
            }
            $notice->save();
            if ($notice->status === 'queued') {
                $id = $notice->id;
                $attempt = $notice->attempt;
                DB::afterCommit(static function () use ($id, $attempt) {
                    try {
                        Bus::dispatch(new SendBidderDecisionNotice($id, $attempt));
                    } catch (Throwable $e) {
                        BidderDecisionNotice::whereKey($id)->where('attempt', $attempt)->where('status', 'queued')->update(['status' => 'failed']);
                        Log::warning('Bidder notice could not be queued.', ['notice_id' => $id, 'exception_type' => $e::class]);
                    }
                });
            }
        }
    }

    private function canPrepare(BidderDecisionNotice $notice, ?string $recipient, bool $retry): bool
    {
        return match ($notice->status) {
            'missing_contact', 'unavailable' => true,
            'queued', 'failed' => $notice->recipient !== $recipient || ($retry && $notice->canRetry()),
            'sending', 'unconfirmed' => $retry && $notice->canRetry(),
            default => false,
        };
    }
}
