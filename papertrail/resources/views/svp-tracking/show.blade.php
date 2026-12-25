@extends(request()->boolean('modal') ? 'layouts.modal' : 'layouts.dashboard')

@php
    $pr = $chain->sourcePrDocument;
    $trackingTitle = $pr?->displayNumber() ?? $chain->chain_number ?? 'SVP Chain';
    $hierarchyView = request()->query('view') === 'hierarchy';
@endphp

@section('title', $trackingTitle . ' Movement | PaperTrail')

@push('vendor-styles')
    <link rel="stylesheet" href="{{ asset('css/pr-status-tracking.css') }}?v={{ filemtime(public_path('css/pr-status-tracking.css')) }}">
@endpush

@section('content')
    @if (! $hierarchyView)
        <section class="dashboard-hero admin-users-hero">
            <div>
                <p class="eyebrow">{{ $eyebrow }}</p>
                <h1>Document Movement</h1>
                <p>Track Purchase Request progress, routing activity, and the next action.</p>
            </div>
            <a href="{{ route($backRoute) }}" class="dashboard-action secondary-action">Back to List</a>
        </section>

        <div class="pr-status-page">
            <div class="pr-status-toolbar">
                <nav class="document-filter-tabs" aria-label="Tracking view">
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'dashboard']) }}" class="is-active" aria-current="page">Dashboard</a>
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'hierarchy']) }}">Hierarchy</a>
                </nav>
            </div>
            @if ($pr)
                <x-documents.pr-status-dashboard :tracking="app(\App\Services\PrStatusTrackingPresenter::class)->present($pr)" />
            @else
                <div class="table-panel empty-state"><strong>No source document linked yet</strong><p>The tracking dashboard will appear once a Purchase Request is linked.</p></div>
            @endif
        </div>
    @else
    <section class="dashboard-hero admin-users-hero">
        <div>
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1>Document Movement</h1>
            <p>Track the document hierarchy, current location, current handler, and recorded routing actions.</p>
        </div>

        <a href="{{ request()->fullUrlWithQuery(['view' => 'dashboard']) }}" class="dashboard-action secondary-action">View Dashboard</a>
        <a href="{{ route($backRoute) }}" class="dashboard-action secondary-action">Back to List</a>
    </section>

    <section class="table-panel svp-movement-page" aria-label="Document movement hierarchy">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Routing History</p>
                <h2>{{ $trackingTitle }}</h2>
            </div>
        </div>

        @if ($pr)
            <x-documents.movement-timeline :document="$pr" class="document-movement--status-tracking" />
        @else
            <div class="empty-state">
                <strong>No source document linked yet</strong>
                <p>The movement hierarchy will appear once this chain has a source Purchase Request document.</p>
            </div>
        @endif
    </section>
    @endif
    @isset($reviewChecks)
        <section class="table-panel svp-movement-page" aria-label="SVP evidence review">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">BAC Secretariat</p>
                    <h2>Workflow evidence for {{ $trackingTitle }}</h2>
                    <p>Checks cover saved links and records. Confirm the applicable rules, approved budget, publication dates and original documents before relying on them.</p>
                </div>
            </div>
            @foreach ($reviewChecks as $check)
                <p><strong>{{ $check['complete'] ? 'Recorded' : 'Review needed' }}</strong> &mdash; {{ $check['label'] }}
                    @unless ($check['complete']) &mdash; {{ $check['message'] }} @endunless
                </p>
            @endforeach
            <h3>SVP posting rules for comparison</h3>
            <p>Use the chain amount only if it matches the approved budget for the contract. Confirm SVP eligibility separately. For projects published before 25 February 2025, review RA 9184. Confirm the governing rules with the BAC if publication is unclear.</p>
            @foreach ($postingComparison as $law => $finding)
                <p><strong>{{ $law }}</strong> &mdash; {{ $finding }}</p>
            @endforeach
            <p><strong>Manual review</strong> &mdash; Verify the quotation deadline before abstract preparation, signatories and supporting documents with the BAC and Accounting Office. This review does not certify legal compliance.</p>
        </section>
    @endisset
@endsection

@push('scripts')
    @unless ($hierarchyView)
        <script src="{{ asset('js/pr-status-tracking.js') }}?v={{ filemtime(public_path('js/pr-status-tracking.js')) }}" defer></script>
    @endunless
@endpush
