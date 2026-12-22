@extends('layouts.dashboard')

@section('title', 'PhilGEPS Posting Record | PaperTrail')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/philgeps-monitoring.css') }}?v={{ filemtime(public_path('css/philgeps-monitoring.css')) }}">
@endpush

@section('content')
    @php($statusKey = $posting->monitoringStatus())
    <section class="dashboard-hero admin-users-hero philgeps-hero">
        <div>
            <p class="eyebrow">PhilGEPS record · {{ $posting->displayNumber() }}</p>
            <h1>{{ $posting->project_title }}</h1>
            <p>{{ $posting->relatedDocumentNumber() ?: 'Linked procurement record' }}</p>
        </div>
        <div class="philgeps-hero-actions">
            <a class="dashboard-action secondary-action" href="https://notices.philgeps.gov.ph/" target="_blank" rel="noopener noreferrer">Open PhilGEPS <span aria-hidden="true">↗</span></a>
            <a class="dashboard-action" href="{{ route('bac-secretariat.philgeps.edit', $posting) }}">Edit Record</a>
        </div>
    </section>

    <p class="philgeps-manual-note"><strong>{{ $posting->monitoringStatusLabel() }}:</strong> This is a PaperTrail record. PaperTrail does not verify data against PhilGEPS. Deadline-based status uses the entered closing date and time in Philippine Standard Time.</p>

    <section class="table-panel philgeps-detail-panel">
        <div class="philgeps-detail-grid">
            <div><span>PhilGEPS reference number</span><strong>{{ $posting->philgeps_reference_number ?: 'Not assigned' }}</strong></div>
            <div><span>Monitoring status</span><strong><span class="philgeps-status-badge {{ $statusKey }}">{{ $posting->monitoringStatusLabel() }}</span></strong></div>
            <div><span>Posting date</span><strong>{{ $posting->posting_date?->format('d M Y') ?: 'Not recorded' }}</strong></div>
            <div><span>Closing date and time (PHT)</span><strong>{{ $posting->closing_at?->copy()->setTimezone('Asia/Manila')->format('d M Y, h:i A') ?: 'Not recorded' }}</strong></div>
            <div class="philgeps-detail-wide"><span>Posting URL</span>
                @if ($posting->posting_url)
                    <a href="{{ $posting->posting_url }}" target="_blank" rel="noopener noreferrer">Open recorded PhilGEPS notice ↗</a>
                @else
                    <strong>Not recorded</strong>
                @endif
            </div>
            <div class="philgeps-detail-wide"><span>Remarks</span><p>{{ $posting->remarks ?: 'No remarks recorded.' }}</p></div>
            <div><span>Created by</span><strong>{{ $posting->createdBy?->name ?: 'Account unavailable' }}</strong></div>
            <div><span>Last updated</span><strong>{{ $posting->updated_at?->copy()->setTimezone('Asia/Manila')->format('d M Y, h:i A') }} PHT</strong></div>
        </div>
    </section>

    <section class="table-panel philgeps-proof-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">Private attachment</p>
                <h2>Proof of Posting</h2>
                <p>Proof files are stored in PaperTrail’s private storage and can be downloaded by authorized BAC Secretariat users.</p>
            </div>
        </div>
        @forelse ($posting->attachments as $attachment)
            @if ($attachment->status === \App\Models\DocumentAttachment::STATUS_ACTIVE)
                <div class="philgeps-proof-row">
                    <div>
                        <strong>{{ $attachment->displayName() }}</strong>
                        <small>{{ $attachment->fileSizeHuman() }} · Added by {{ $attachment->uploadedBy?->name ?: 'Account unavailable' }} · {{ $attachment->created_at?->copy()->setTimezone('Asia/Manila')->format('d M Y, h:i A') }} PHT</small>
                    </div>
                    <a class="dashboard-action secondary-action" href="{{ route('bac-secretariat.philgeps.proof.download', [$posting, $attachment]) }}">Download</a>
                </div>
            @endif
        @empty
            <div class="empty-state"><strong>No proof has been attached</strong><p>Upload a proof file when you update this record.</p></div>
        @endforelse
    </section>
@endsection
