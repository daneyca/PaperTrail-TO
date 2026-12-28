@php
    $schedule = $record->bidding_timeline ?? [];
    $warnings = $timelineReview['issues'] ?? [];
    $confirmed = !empty($schedule['confirmed']) && !$warnings;
    $retry = in_array(old('action'), ['check', 'confirm'], true);
    $value = fn ($name) => $retry ? old($name) : ($schedule[$name] ?? null);
@endphp
<style>
.cb-timeline summary{cursor:pointer;padding:15px;font-weight:700}
.cb-timeline form{display:grid;gap:14px;padding:0 16px 16px}
.cb-timeline .date-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,215px),1fr));gap:12px}
.cb-timeline .date-fields label{display:grid;align-content:start;gap:5px;font-weight:600}
.cb-timeline input:not([type=checkbox]),.cb-timeline select{width:100%;min-width:0;padding:9px;border:1px solid #91a5c277;border-radius:7px;background:transparent;color:inherit;font:inherit}
.cb-timeline .window{border-left:3px solid #3478cf;background:#3478cf0a;padding:10px}
.cb-timeline .actions{display:flex;flex-wrap:wrap;gap:10px}
.cb-timeline .alerts{padding:12px 12px 12px 32px;border-left:4px solid #de8720;background:#e6921914}
</style>
<details class="cb-support-panel cb-timeline" @if($schedule || $retry) open @endif>
    <summary>RA 9184 bidding timeline · {{ $confirmed ? 'Confirmed' : ($warnings ? 'Review required' : ($schedule ? 'Awaiting confirmation' : 'Check dates')) }}</summary>
    <form action="{{ route('bac-secretariat.competitive-bidding.supporting-documents.timeline', $record) }}" method="post">
        @csrf
        @method('PATCH')
        <p>For standard competitive bidding published before February 25, 2025. Use the original advertisement date and the approved budget for this contract. Review exceptions separately.</p>
        @if($timelineReview && !$retry)
            <strong>Saved review · {{ $schedule['checked_at'] ?? '' }}</strong>
            @if($warnings)
                <ul class="alerts" role="alert">@foreach($warnings as $warning)<li>{{ $warning }}</li>@endforeach</ul>
            @else
                <p role="status">The saved dates passed the selected timing checks.</p>
            @endif
            <div class="date-fields">
                @foreach($timelineReview['limits'] as $label => $date)
                    <div class="window">{{ $label }}<br><strong>{{ $date }}</strong></div>
                @endforeach
            </div>
        @endif
        @if($retry)<strong>The attempted changes below have not been saved. Review the warnings above.</strong>@endif
        <div class="date-fields">
            <label>Procurement category
                <select name="category">
                    <option value="">Select category</option>
                    @foreach(\App\Services\Ra9184Timeline::TYPES as $key => $name)
                        <option value="{{ $key }}" @selected($value('category') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            @foreach(\App\Services\Ra9184Timeline::DATES as $key => $name)
                <label>{{ $name }}<input type="date" name="{{ $key }}" value="{{ $value($key) }}"></label>
            @endforeach
        </div>
        <label><input type="checkbox" name="extended" value="1" @checked($value('extended'))> The procuring entity requires 30 days for bid preparation under §22.2.</label>
        <label>Additional non-working days under §38.2
            <input name="holidays" value="{{ $value('holidays') }}" placeholder="YYYY-MM-DD, YYYY-MM-DD" maxlength="1500">
        </label>
        <small>The conference is optional below PHP 1,000,000. Enter relevant holidays and declared closures. Maximum deadlines roll forward past weekends and listed dates. Check exceptional BAC arrangements separately. For consulting services, include submission of the evaluation results to the HoPE.</small>
        <p>Saving a draft replaces the previous schedule and clears its confirmation. Confirmation checks dates only. Staff must verify continuous posting and supporting evidence.</p>
        <div class="actions">
            <button type="submit" name="action" value="check" class="dashboard-action">Save draft and check dates</button>
            <button type="submit" name="action" value="confirm" class="dashboard-action">Confirm timeline</button>
        </div>
        <small><a href="https://www.gppb.gov.ph/wp-content/uploads/2024/07/Updated-2016-Revised-IRR-of-RA-No.-9184-as-of-19-July-2024.pdf" target="_blank" rel="noopener">2016 revised IRR</a> · <a href="https://www.gppb.gov.ph/wp-content/uploads/2025/10/GPPB-Resolution-No.-05-2025.pdf" target="_blank" rel="noopener">GPPB Circular 01-2025 §5.1</a></small>
    </form>
</details>
