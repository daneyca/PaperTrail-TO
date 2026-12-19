<?php

namespace App\Services;

use App\Models\AnnualProcurementPlan;
use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfficialDocumentNumberService
{
    public const FUNDS = ['101' => 'General Fund', '401' => 'Trust Fund', '221' => 'Special Fund'];

    public function __construct(private OfficialPrNumberService $prNumbers)
    {
    }

    /** A linked PR is authoritative. Standalone orders use the fund selected by staff. */
    public function poFund(PurchaseOrder $order, ?string $selected = null): ?string
    {
        $source = $this->sourcePr($order);
        if ($source) {
            return $this->sourceFund($source);
        }
        $fund = $selected ?: $order->official_fund_code;
        return isset(self::FUNDS[$fund]) ? $fund : null;
    }

    public function sourcePr(PurchaseOrder $order): ?ProcurementDocument
    {
        return $order->sourcePrDocument ?: $order->sourceAbstract?->sourcePrDocument
            ?: $order->sourceBacResolution?->sourcePrDocument ?: $order->sourceAbstract?->sourceRfq?->sourcePrDocument;
    }

    public function sourceFund(ProcurementDocument $source): ?string
    {
        return $this->prNumbers->fundCode($source) ?? ($this->prNumbers->parts((string) $source->pr_no)['fund'] ?? null);
    }

    public function preview(Rfq|PurchaseOrder $document, string $date, ?string $fund = null): ?string
    {
        return $document instanceof PurchaseOrder
            ? $this->number('PO', $date, $this->poFund($document, $fund), false)
            : $this->number('RFQ', $date, null, false);
    }

    /** Reserve the number and save it with the document in one transaction. */
    public function issue(Rfq|PurchaseOrder $document, string|DateTimeInterface|null $date, ?string $selectedFund = null): string
    {
        return DB::transaction(function () use ($document, $date, $selectedFund) {
            $record = $document->newQuery()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
            $isOrder = $record instanceof PurchaseOrder;
            $column = $isOrder ? 'po_number' : 'rfq_number';
            $dateColumn = $isOrder ? 'po_date' : 'rfq_date';
            if (filled($record->$column)) {
                $document->setAttribute($column, $record->$column);
                return $record->$column;
            }
            $officialDate = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;
            if (! $officialDate) {
                throw ValidationException::withMessages([$dateColumn => 'Choose the official document date before assigning a number.']);
            }
            $fund = $isOrder ? $this->poFund($record, $selectedFund) : null;
            if ($isOrder && ! $fund) {
                throw ValidationException::withMessages(['official_fund_code' => 'Choose a fund for a standalone PO. For a PO linked to a PR, check that the PR has a General, Trust, or Special Fund.']);
            }

            $attributes = [
                $column => $this->number($isOrder ? 'PO' : 'RFQ', $officialDate, $fund, true),
                $dateColumn => $officialDate,
            ];
            if ($isOrder) {
                $attributes['official_fund_code'] = $fund;
            }
            $record->forceFill($attributes)->save();
            $document->forceFill($attributes);

            return $record->$column;
        }, 5);
    }

    public function ensureAppNumber(AnnualProcurementPlan $plan): void
    {
        DB::transaction(function () use ($plan) {
            $record = AnnualProcurementPlan::whereKey($plan->getKey())->lockForUpdate()->firstOrFail();
            $number = $record->app_number ?: $record->app_no;
            if (blank($number)) {
                $number = $this->number('APP', (string) ($record->fiscal_year ?: now()->year), null, true);
            }
            if (blank($record->app_number)) {
                $record->forceFill(['app_number' => $number])->save();
            }
            $plan->setAttribute('app_number', $number);
        }, 5);
    }

    /** Reservation runs inside the transaction that creates the Supplemental APP. */
    public function supplementalAppNumber(int $year, bool $reserve = false): string
    {
        return $this->number('SAPP', (string) $year, null, $reserve);
    }

    private function number(string $type, string $date, ?string $fund, bool $issue): ?string
    {
        if ($type === 'PO' && $fund === null) {
            return null;
        }
        $year = substr($date, 0, 4);
        $key = ['document_type' => $type, 'fund' => $fund ?? '', 'year' => (int) $year];
        $counter = DB::table('official_number_counters')->where($key);
        if ($issue) {
            DB::table('official_number_counters')->insertOrIgnore([...$key, 'last_number' => 0]);
            $counter->lockForUpdate();
        }
        $last = (int) $counter->value('last_number');
        $isOrder = $type === 'PO';
        [$table, $columns, $digits] = match ($type) {
            'PO' => ['purchase_orders', ['po_number'], 3],
            'RFQ' => ['rfqs', ['rfq_number'], 3],
            'APP' => ['annual_procurement_plans', ['app_number', 'app_no'], 4],
            'SAPP' => ['supplemental_apps', ['supplemental_app_number'], 3],
        };
        $column = $columns[0];
        $prefix = ($fund ?? $type).'-'.$year.'-';
        $regex = '/\A'.preg_quote($prefix, '/').($isOrder ? '(?:0[1-9]|1[0-2])-' : '').'([0-9]+)\z/i';
        if ($last === 0) {
            // Continue the register even if the earlier numbers were entered by hand.
            foreach ($columns as $legacyColumn) {
                $rows = DB::table($table)->select('id', $legacyColumn)->where($legacyColumn, 'like', $prefix.'%');
                foreach ($rows->lazyById(500) as $row) {
                    if (preg_match($regex, trim($row->$legacyColumn), $match)) {
                        $last = max($last, (int) $match[1]);
                    }
                }
            }
        }
        $datedPrefix = $prefix.($isOrder ? substr($date, 5, 2).'-' : '');
        do {
            if ($last >= 999999999) {
                throw ValidationException::withMessages([$column => 'This annual numbering series is full.']);
            }
            $number = $datedPrefix.str_pad((string) ++$last, $digits, '0', STR_PAD_LEFT);
            $existing = DB::table($table);
            foreach ($columns as $existingColumn) {
                $existing->orWhere($existingColumn, $number);
            }
        } while ($existing->exists());
        if ($issue) {
            DB::table('official_number_counters')->where($key)->update(['last_number' => $last]);
        }
        return $number;
    }
}
