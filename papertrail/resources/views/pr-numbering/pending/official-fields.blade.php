@php
    $numbers = app(\App\Services\OfficialDocumentNumberService::class);
    $isOrder = $record instanceof \App\Models\PurchaseOrder;
    $numberKey = $isOrder ? 'po_number' : 'rfq_number';
    $dateKey = $isOrder ? 'po_date' : 'rfq_date';
    $date = old($dateKey, $record->$dateKey?->format('Y-m-d') ?? now('Asia/Manila')->toDateString());
    $date = is_string($date) ? $date : '';
    $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $fund = $isOrder ? old('official_fund_code', $record->official_fund_code) : null;
    $preview = $parsed && $parsed->format('Y-m-d') === $date
        ? ($record->$numberKey ?: $numbers->preview($record, $date, is_string($fund) ? $fund : null)) : null;
    $previewRoute = $isOrder ? 'pr-numbering.purchase-orders.number-preview' : 'pr-numbering.rfqs.number-preview';
@endphp

@if ($isOrder && blank($record->$numberKey))
    @include('pr-numbering.pending.po-fund', ['order' => $record])
@endif
<div class="pr-numbering-field">
    <label for="{{ $numberKey }}">{{ $isOrder ? 'PO' : 'RFQ' }} number (automatic)</label>
    <input id="{{ $numberKey }}" type="text" readonly value="{{ $preview }}" placeholder="{{ $isOrder ? 'Choose a fund and date' : 'Choose the RFQ date' }}" aria-describedby="official-number-help"
           data-official-number data-preview-url="{{ route($previewRoute, $record) }}">
    <span id="official-number-help" class="muted-text" role="status" data-official-number-help>The next available number is assigned when you save.</span>
    @error('official_number')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="pr-numbering-field">
    <label for="{{ $dateKey }}">{{ $isOrder ? 'PO' : 'RFQ' }} date</label>
    <input id="{{ $dateKey }}" name="{{ $dateKey }}" type="date" value="{{ $date }}" required data-official-date>
    @error($dateKey)<span class="field-error">{{ $message }}</span>@enderror
</div>
