<?php

namespace App\Jobs;

use App\Models\BidderDecisionNotice;
use App\Services\BidderNoticeDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendBidderDecisionNotice implements ShouldQueue
{
    use Dispatchable, Queueable;

    // A provider can accept a message before a connection times out.
    public int $tries = 1;
    public int $timeout = 40;
    public bool $failOnTimeout = true;

    public function __construct(public int $noticeId, public int $attempt)
    {
        $this->onQueue('mail');
    }

    public function handle(BidderNoticeDelivery $delivery): void
    {
        $attempt = BidderDecisionNotice::whereKey($this->noticeId)->where('attempt', $this->attempt);
        if (! (clone $attempt)->where('status', 'queued')->update(['status' => 'sending'])) {
            return;
        }

        $notice = (clone $attempt)->with('supplier.record')->first();
        if (! $notice) {
            return;
        }

        if ($notice->supplier?->decision_revision !== $notice->revision) {
            $result = ['status' => 'superseded'];
        } else {
            try {
                $result = $delivery->send($notice);
            } catch (Throwable $e) {
                Log::warning('Bidder notice delivery could not be confirmed.', ['notice_id' => $notice->id, 'exception_type' => $e::class]);
                $result = ['status' => 'unconfirmed'];
            }
        }

        if ($result['status'] === 'accepted') {
            $result['accepted_at'] = now();
        }
        $attempt->where('status', 'sending')->update($result);
    }

    public function failed(?Throwable $exception): void
    {
        $attempt = BidderDecisionNotice::whereKey($this->noticeId)->where('attempt', $this->attempt);
        (clone $attempt)->where('status', 'sending')->update(['status' => 'unconfirmed']);
        $attempt->where('status', 'queued')->update(['status' => 'failed']);
    }
}
