<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PhilgepsPosting extends Model
{
    public const STATUS_PENDING_POSTING = 'pending_posting';
    public const STATUS_POSTED = 'posted';
    public const STATUS_CLOSING_SOON = 'closing_soon';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_CANCELLED = 'cancelled';

    public const REMINDER_WINDOW_HOURS = 72;

    protected $fillable = [
        'related_document_type',
        'related_document_id',
        'philgeps_reference_number',
        'project_title',
        'posting_date',
        'closing_at',
        'posting_url',
        'status',
        'remarks',
        'created_by_user_id',
        'updated_by_user_id',
        'last_reminder_date',
    ];

    protected $casts = [
        'posting_date' => 'date',
        'closing_at' => 'datetime',
        'last_reminder_date' => 'date',
    ];

    public function relatedDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'related_document_type', 'related_document_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(DocumentAttachment::class, 'attachable')->latest();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function monitoringStatus(?Carbon $now = null): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return self::STATUS_CANCELLED;
        }

        if ($this->status !== self::STATUS_POSTED || ! $this->closing_at) {
            return self::STATUS_PENDING_POSTING;
        }

        $manilaNow = ($now ?? Carbon::now('Asia/Manila'))->copy()->setTimezone('Asia/Manila');
        $closingAt = $this->closing_at->copy()->setTimezone('Asia/Manila');

        if ($closingAt->lessThanOrEqualTo($manilaNow)) {
            return self::STATUS_CLOSED;
        }

        if ($closingAt->lessThanOrEqualTo($manilaNow->copy()->addHours(self::REMINDER_WINDOW_HOURS))) {
            return self::STATUS_CLOSING_SOON;
        }

        return self::STATUS_POSTED;
    }

    public function monitoringStatusLabel(?Carbon $now = null): string
    {
        return match ($this->monitoringStatus($now)) {
            self::STATUS_PENDING_POSTING => 'Pending Posting',
            self::STATUS_CLOSING_SOON => 'Closing Soon',
            self::STATUS_CLOSED => 'Closed',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Posted',
        };
    }

    public function displayNumber(): string
    {
        return 'GEPS-' . str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function relatedDocumentNumber(): ?string
    {
        $document = $this->relatedDocument;

        if (! $document) {
            return null;
        }

        if (method_exists($document, 'displayNumber')) {
            return $document->displayNumber();
        }

        foreach ([
            'document_reference_number', 'tracking_number', 'pr_no', 'rfq_number',
            'resolution_number', 'abstract_number', 'po_number', 'inspection_number', 'app_number',
        ] as $attribute) {
            if (filled($document->{$attribute} ?? null)) {
                return (string) $document->{$attribute};
            }
        }

        return null;
    }
}
