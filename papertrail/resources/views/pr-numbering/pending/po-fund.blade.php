@php
    $fundNames = \App\Services\OfficialDocumentNumberService::FUNDS;
    $source = isset($sourceDocument) ? $sourceDocument : app(\App\Services\OfficialDocumentNumberService::class)->sourcePr($order);
    $code = $source ? app(\App\Services\OfficialDocumentNumberService::class)->sourceFund($source) : null;
@endphp
<div class="pr-numbering-field">
    <label for="official_fund_code">Fund for the PO number</label>
    @if ($source)
        <input id="official_fund_code" readonly value="{{ $code ? $fundNames[$code].' ('.$code.')' : 'Check the fund on the linked PR' }}">
    @else
        <select id="official_fund_code" name="official_fund_code" data-official-fund @required($requireFund ?? true)>
            <option value="">Choose a fund</option>
            @foreach ($fundNames as $value => $label)
                <option value="{{ $value }}" @selected((string) old('official_fund_code', $order->official_fund_code) === (string) $value)>{{ $label }} ({{ $value }})</option>
            @endforeach
        </select>
    @endif
    @error('official_fund_code')<span class="field-error">{{ $message }}</span>@enderror
</div>
