@php
    $comparison = $abstract->suppliers_json['comparison'] ?? null;
@endphp
@if ($isEditable || $comparison)
<section class="quote-comparison no-print" aria-label="Supplier comparison">
    <style>
        .quote-comparison { margin:16px 0; padding:16px; border:1px solid #dbe4ef; background:var(--surface,#fff); min-width:0; max-width:100%; }
        .quote-comparison p { margin:6px 0 12px; font-size:13px; }
        .quote-comparison table { border-collapse:collapse; width:100%; min-width:830px; font-size:13px; font-variant-numeric:tabular-nums; }
        .quote-comparison :is(th,td) { padding:9px 6px; text-align:left; border-bottom:1px solid #dbe4ef; }
        .quote-comparison tr[data-best="true"] { background:#16a34a18; }
        .quote-comparison :is(input,select) { max-width:155px; padding:6px; border-radius:6px; border:1px solid #cbd5e1; font:inherit; }
        .quote-comparison input[type="number"] { width:80px; }
        .quote-comparison [data-result] { padding:10px; margin-bottom:0; background:#2563eb10; font-weight:600; }
    </style>
    <strong>Supplier comparison · PHP</strong>
    <p>Enter unit prices above. Each line is quantity × unit price. The discount applies once to the whole offer. Only complete offers receive a price rank. Item minimums are before discounts.</p>
    <p>Record the BAC’s assessment and its reference. A price rank alone does not authorize an award.</p>
    @if (isset($errors) && $errors->has('comparison')) <p role="alert">{{ $errors->first('comparison') }}</p> @endif
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Supplier</th><th>Gross</th><th>Discount %</th><th>Net</th><th>Price rank</th><th>BAC assessment</th><th>Evaluation reference</th></tr></thead>
            <tbody>
            @foreach(range(1,5) as $i)
                @php $offer = $comparison['offers'][$i] ?? []; @endphp
                @if ($isEditable || filled($offer['name'] ?? ''))
                <tr data-offer="{{ $i }}" data-best="{{ ($comparison['candidate'] ?? null) === $i ? 'true' : 'false' }}">
                    <th scope="row" data-name>{{ $offer['name'] ?? 'Supplier '.$i }}</th>
                    <td data-gross>{{ $offer['gross'] ?? '—' }}</td>
                    @if ($isEditable)
                        <td><input aria-label="Supplier {{ $i }} discount percent" name="terms[{{ $i }}][discount]" type="number" min="0" max="99.99" step="0.01" value="{{ old("terms.$i.discount", $offer['discount'] ?? 0) }}"></td>
                    @else
                        <td>{{ $offer['discount'] }}</td>
                    @endif
                    <td data-net>{{ $offer['net'] ?? '—' }}</td>
                    <td data-rank>{{ $offer['rank'] ?? 'Incomplete' }}{{ !empty($offer['tie']) ? ' · Tie' : '' }}</td>
                    @if ($isEditable)
                        <td><select aria-label="Supplier {{ $i }} BAC assessment" name="terms[{{ $i }}][assessment]">
                            @foreach(['pending'=>'Pending review','responsive'=>'Responsive','non-responsive'=>'Non-responsive'] as $code=>$label)
                                <option value="{{ $code }}" @selected(old("terms.$i.assessment", $offer['assessment'] ?? 'pending') === $code)>{{ $label }}</option>
                            @endforeach
                        </select></td>
                        <td><input aria-label="Supplier {{ $i }} evaluation reference" name="terms[{{ $i }}][reference]" maxlength="150" placeholder="BAC record no." value="{{ old("terms.$i.reference", $offer['reference'] ?? '') }}"></td>
                    @else
                        <td>{{ ucfirst($offer['assessment']) }}</td>
                        <td>{{ $offer['reference'] ?: '—' }}</td>
                    @endif
                </tr>
                @endif
            @endforeach
            </tbody>
        </table>
    </div>
    <p data-result aria-live="polite">{{ !empty($comparison['candidate']) ? 'Lowest responsive offer · '.$abstract->lowest_supplier_name.' · PHP '.$abstract->lowest_total_amount : 'No unique lowest responsive offer. Review incomplete quotations, pending assessments and ties.' }}</p>
</section>
@endif
