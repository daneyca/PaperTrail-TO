<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BidderDecisionNotice extends Model
{
    protected $fillable = ['recorded_by_user_id', 'revision', 'decision', 'channel', 'recipient', 'status', 'provider_reference', 'accepted_at'];
    protected $casts = ['revision' => 'integer', 'attempt' => 'integer', 'accepted_at' => 'datetime'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(CompetitiveBiddingSupplier::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'missing_contact' => $this->channel === 'email' ? 'Add an email address' : 'Add a mobile number',
            'unavailable' => 'Service needs setup',
            'queued' => 'Waiting to send',
            'sending' => 'Sending',
            'accepted' => 'Accepted by service',
            'failed' => 'Could not send',
            'unconfirmed' => 'Delivery unconfirmed',
            'superseded' => 'Decision changed',
            default => 'Unknown status',
        };
    }

    public function canRetry(): bool
    {
        return in_array($this->status, ['failed', 'unconfirmed', 'unavailable'], true)
            || (in_array($this->status, ['queued', 'sending'], true) && $this->updated_at->lt(now()->subMinutes(10)));
    }
}
