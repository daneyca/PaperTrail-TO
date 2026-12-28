@if($sourceRfq ?? null)
    @php
        $notice = app(\App\Services\SvpTimelineReview::class)->posting($sourceRfq);
        $saved = $abstract->svp_review ?? [];
        $field = fn ($key, $fallback = null) => old('svp_review.'.$key, $saved[$key] ?? $fallback);
        $published = $notice?->posting_date?->toDateString() ?? $field('published');
        $basis = $field('law', $published ? ($published < '2025-02-25' ? '9184' : '12009') : null);
    @endphp
    <section class="table-panel no-print" style="padding:16px;margin:12px 0;display:grid;gap:12px" data-svp-review>
        <strong>SVP quotation checks · RFQ ABC ₱{{ number_format((float) $sourceRfq->abc_amount, 2) }}</strong>
        <p>Use the BAC records, including paper invitations and quotations. Save a draft to finish later.</p>
        @if($errors->has('svp_review'))
            <div role="alert" class="cb-support-alert cb-support-alert--error">
                @foreach($errors->get('svp_review') as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px">
            <label>Applicable rules
                <select name="svp_review[law]">
                    <option value="">Confirm with the BAC</option>
                    <option value="9184" @selected($basis == '9184')>RA 9184 · Annex H</option>
                    <option value="12009" @selected($basis == '12009')>RA 12009 · Section 34</option>
                </select>
            </label>
            <label>Publication date, if posted
                <input name="svp_review[published]" type="date" value="{{ $published }}" @readonly($notice?->posting_date)>
            </label>
            <label>Final quotation deadline (PHT)
                <input type="datetime-local" name="svp_review[deadline]" value="{{ $field('deadline', $notice?->closing_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d\TH:i')) }}">
            </label>
            <label>Qualified recipients invited
                <input type="number" min="0" name="svp_review[invited]" placeholder="At least 3" value="{{ $field('invited') }}">
            </label>
            <label>Quotations received by deadline
                <input type="number" min="0" name="svp_review[received]" placeholder="At least 1" value="{{ $field('received') }}">
            </label>
            <label>Supporting record references
                <input name="svp_review[evidence]" maxlength="250" placeholder="Invitation log, receipt register, extension" value="{{ $field('evidence') }}">
            </label>
        </div>
        <div role="status" aria-live="polite" data-notice></div>
        <label data-channels><input type="checkbox" name="svp_review[channels]" value="1" @checked(old('svp_review') ? old('svp_review.channels') : ($saved['channels'] ?? false))> I checked three calendar days of posting on PhilGEPS, at the procuring entity’s premises and on its website if available.</label>
        <small>For a required posting, use PhilGEPS Monitoring to link the notice and proof directly to this RFQ. Record any extension in the supporting references.</small>
    </section>
    <style>
    [data-svp-review] div label{display:grid;gap:5px}
    [data-svp-review] div :is(select,input){min-width:0;width:100%;padding:8px;color:inherit;background:transparent;border:1px solid #839abd77;border-radius:7px}
    [data-svp-review] [data-notice]{padding:10px;border-left:4px solid #eda917;background:#eda91712}
    </style>
    <script>
    (() => {
        const box = document.currentScript.previousElementSibling.previousElementSibling;
        const input = key => box.querySelector('[name="svp_review['+key+']"]').value;
        const show = () => {
            const law = input('law');
            const abc = Number(@json($sourceRfq->abc_amount));
            const needed = law && abc > (law === '9184' ? 50000 : 200000);
            box.querySelector('[data-channels]').hidden = !needed;
            const notes = [];
            if (!abc) notes.push('Check the RFQ budget.');
            else if (!law) notes.push('Confirm the applicable rules with the BAC.');
            else if (needed) notes.push(@json($notice ? 'Check the linked PhilGEPS proof and publication period.' : 'A posted PhilGEPS notice linked to this RFQ is required.'));
            else notes.push('The amount falls within the posting exemption for the selected rules.');
            if (law && input('published') && (input('published') < '2025-02-25') !== (law === '9184')) notes.push('Check the publication date against the selected rules.');
            if (input('deadline') && Date.parse(input('deadline') + ':00+08:00') >= Date.now()) notes.push('Wait until the quotation deadline has passed.');
            if (input('invited') && +input('invited') < 3) notes.push('Invite at least three qualified recipients.');
            if (input('received') && +input('received') < 1) notes.push('At least one quotation is needed.');
            box.querySelector('[data-notice]').textContent = notes.join(' ');
        };
        box.addEventListener('input', show);
        show();
    })();
    </script>
@endif
