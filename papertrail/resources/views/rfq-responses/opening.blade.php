@extends('layouts.dashboard')
@section('title', 'Sealed Quotations | PaperTrail')
@section('content')
<section class="dashboard-hero admin-users-hero">
    <div><p class="eyebrow">BAC Chairperson</p><h1>Sealed Quotations</h1>
    <p>Electronic RFQs only · Philippine Standard Time. Register an opening key before supplier invitations.</p></div>
</section>
<p class="table-panel" style="padding:16px">Keep the private key file in secure offline custody. PaperTrail cannot recover a lost file. Registration locks the opening time and Chair account for this RFQ. Only open responses during the authorized BAC session.</p>
<style>
.opening-panel{padding:18px;margin:14px 0}.opening-panel form{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin:12px 0}
.opening-panel label{display:grid;gap:5px;max-width:100%}.opening-panel input{border:1px solid #adbfd3;padding:8px;border-radius:6px;max-width:100%}
.opening-panel [role=alert]{color:#b42318}.opening-panel button{cursor:pointer}
</style>
@forelse($records as $rfq)
<section class="table-panel opening-panel">
    <p class="eyebrow">{{ $rfq->rfq_number }}</p>
    <h2>{{ $rfq->purpose }}</h2>
    @if (!$rfq->opening_public_key)
        <p>Supplier deadlines end at 11:59 PM. Choose an opening on a later day.</p>
        <form data-register="{{ $rfq->id }}" method="post" action="{{ route('bac-chair.sealed.register',$rfq) }}" autocomplete="off">
            @csrf
            <label>Official opening (PHT)<input type="datetime-local" required name="opening"></label>
            <label>Account password<input type="password" required name="current_password" autocomplete="current-password"></label>
            <button disabled type="button" data-download class="dashboard-action secondary-action">1. Download key</button>
            <label>Confirm saved key file<input type="file" required accept=".json"></label>
            <button disabled type="submit" class="dashboard-action">2. Register opening</button>
        </form>
    @else
        <p>Opening · {{ $rfq->opening_at->timezone('Asia/Manila')->format('M d, Y h:i A') }} PHT · Key ID {{ substr(hash('sha256',$rfq->opening_public_key),0,16) }}</p>
        @forelse($rfq->supplierQuotations as $quote)
            <p><strong>{{ $quote->supplier_name }}</strong> · {{ $quote->opened_at ? 'Opened · ' : '' }}{{ ucfirst($quote->status) }}</p>
            @if ($quote->status === 'sealed' && $rfq->opening_at->lte(now()))
            <form data-challenge="{{ route('bac-chair.sealed.challenge',$quote) }}" method="post" action="{{ route('bac-chair.sealed.open',$quote) }}" autocomplete="off">
                @csrf
                <label>Chair key file<input type="file" required accept=".json"></label>
                <label>Opening minutes reference<input name="session_reference" maxlength="120" required></label>
                <label>Account password<input type="password" required name="current_password" autocomplete="current-password"></label>
                <label><span><input type="checkbox" name="confirmed" value="1" required> Official session is in progress</span></label>
                <button disabled type="submit" class="dashboard-action">Open quotation</button>
            </form>
            @endif
        @empty
            <p>Ready for supplier invitations.</p>
        @endforelse
    @endif
    <p role="alert"></p>
</section>
@empty
    <p>No controlled digital RFQs assigned or awaiting setup.</p>
@endforelse
{{ $records->links() }}
<script type="module" src="{{ asset('js/sealed-quotation.js') }}" defer></script>
@endsection
