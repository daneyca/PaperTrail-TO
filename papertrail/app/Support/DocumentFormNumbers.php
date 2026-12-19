<?php

namespace App\Support;

use App\Models\AbstractQuotation;
use App\Models\PurchaseOrder;
use App\Models\Rfq;

class DocumentFormNumbers
{
    /** Saved spreadsheet layouts can still contain the value from the draft. */
    public static function rfq(?string $html, Rfq $rfq, bool $controlDate): ?string
    {
        if (! $html) {
            return $html;
        }
        if ($rfq->procurement_officer_user_id) {
            $html = self::cell($html, 'procurement_officer_name', (string) $rfq->procurement_officer_name);
        }
        $html = self::cell($html, 'rfq_number', $rfq->rfq_number ?: 'Assigned on issue');
        if ($controlDate || filled($rfq->rfq_number)) {
            $html = self::cell($html, 'rfq_date', $rfq->rfq_date?->format('Y-m-d') ?: 'Assigned on issue');
        }
        return $html;
    }

    public static function purchaseOrder(?string $html, PurchaseOrder $order, ?string $prNumber): ?string
    {
        if (! $html) {
            return $html;
        }
        $html = self::cell($html, 'po_number', $order->po_number ?: 'Assigned on submission');
        if (filled($order->po_number)) {
            $html = self::cell($html, 'po_date', $order->po_date?->format('Y-m-d') ?? '');
        }
        foreach (['authorized_official_name', 'authorized_official_designation', 'accountant_name', 'accountant_designation'] as $field) {
            if (filled($order->$field) || $order->isEditable()) {
                $html = self::cell($html, $field, (string) $order->$field);
            }
        }
        return self::cell($html, 'pr_numbers', $prNumber ?? '');
    }

    public static function abstract(?string $html, AbstractQuotation $abstract): ?string
    {
        if (! $html) {
            return $html;
        }
        if (filled($abstract->abstract_number)) {
            return self::cell($html, 'abstract_number', $abstract->abstract_number);
        }
        // Remove the old standard number row without disturbing a customized layout.
        $html = preg_replace('~<tr\b[^>]*>\s*(?:<td\b[^>]*>\s*(?:&nbsp;)?\s*</td>\s*)*<td\b[^>]*>\s*No\.?\s*</td>\s*<td\b[^>]*\bdata-field=(["\'])abstract_number\1[^>]*>(?:(?!</td>).)*</td>\s*</tr>~is', '', $html) ?? $html;
        return self::cell($html, 'abstract_number', '');
    }

    private static function cell(string $html, string $field, string $value): string
    {
        return preg_replace_callback(
            '~(<(td|span|div)\b[^>]*\bdata-field=(["\'])'.$field.'\3[^>]*>).*?</\2>~is',
            static function ($match) use ($value) {
                $opening = preg_replace('~\scontenteditable(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+))?~i', '', $match[1]);
                return substr($opening, 0, -1).' contenteditable="false">'.e($value).'</'.$match[2].'>';
            },
            $html
        ) ?? $html;
    }
}
