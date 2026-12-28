<?php

namespace App\Services;

use App\Models\DocumentAttachment;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PoChecklist
{
    public const FILES = [
        'philgeps_certificate' => 'PhilGEPS Certificate',
        'omnibus_sworn_statement' => 'Omnibus Sworn Statement',
        'tax_clearance' => 'Tax Clearance',
    ];

    public function checks(PurchaseOrder $order): array
    {
        $files = $order->exists ? DocumentAttachment::where('attachable_type', PurchaseOrder::class)
            ->where('attachable_id', $order->id)->where('status', DocumentAttachment::STATUS_ACTIVE)
            ->where('disk', 'local')->whereIn('attachment_category', array_keys(self::FILES))->get() : collect();
        $seen = [];
        $checks = [];
        foreach (self::FILES as $category => $label) {
            $complete = false;
            foreach ($files->where('attachment_category', $category) as $file) {
                if (! $file->file_path || ! $file->file_hash || isset($seen[$file->file_hash])) {
                    continue;
                }
                $path = Storage::disk('local')->path($file->file_path);
                if (is_file($path) && is_readable($path) && filesize($path) > 0 && hash_equals($file->file_hash, hash_file('sha256', $path))) {
                    $seen[$file->file_hash] = true;
                    $complete = true;
                    break;
                }
            }
            $checks[$category] = compact('label', 'complete') + ['message' => "Save a draft and upload a distinct, intact $label in Supporting Documents."];
        }

        return $checks;
    }

    public function enforce(PurchaseOrder $order): void
    {
        if (! $order->isDirty('status') || ! in_array($order->status, ['pending_control', 'submitted', 'prepared', 'approved', 'fund_certified', 'issued', 'forwarded_to_supplier', 'completed'], true)) {
            return;
        }
        $missing = collect($this->checks($order))->where('complete', false)->pluck('message');
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['attachments' => $missing->all()]);
        }
    }
}
