@extends('layouts.dashboard')

@section('title', 'PhilGEPS Monitoring | PaperTrail')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/philgeps-monitoring.css') }}?v={{ filemtime(public_path('css/philgeps-monitoring.css')) }}">
@endpush

@section('content')
    <section class="dashboard-hero admin-users-hero philgeps-hero">
        <div>
            <p class="eyebrow">BAC Secretariat · Posting Monitoring</p>
            <h1>PhilGEPS Monitoring</h1>
            <p>Open the official portal and keep PaperTrail records of posting details and closing deadlines.</p>
        </div>
        <div class="philgeps-hero-actions">
            <a class="dashboard-action secondary-action" href="https://notices.philgeps.gov.ph/" target="_blank" rel="noopener noreferrer">Open PhilGEPS <span aria-hidden="true">↗</span></a>
            <a class="dashboard-action" href="{{ route('bac-secretariat.philgeps.create') }}">Record Posting</a>
        </div>
    </section>

    <p class="philgeps-manual-note"><strong>Manual records:</strong> PaperTrail does not connect to PhilGEPS or confirm that a notice is live. “Closing Soon” and “Closed” are calculated from the date and time entered here.</p>

    <section class="philgeps-status-grid" aria-label="PhilGEPS posting statuses">
        @foreach ([
            'pending_posting' => ['Pending Posting', 'amber'],
            'posted' => ['Posted', 'blue'],
            'closing_soon' => ['Closing Soon', 'orange'],
            'closed' => ['Closed', 'slate'],
            'cancelled' => ['Cancelled', 'red'],
        ] as $statusKey => [$statusLabel, $tone])
            <a class="philgeps-status-card {{ $tone }}" href="{{ route('bac-secretariat.philgeps.index', ['status' => $statusKey]) }}">
                <span>{{ $stats[$statusKey] ?? 0 }}</span>
                <strong>{{ $statusLabel }}</strong>
            </a>
        @endforeach
    </section>

    <section class="table-panel philgeps-table-panel" aria-label="PhilGEPS posting records">
        <x-document-filter-card :action="route('bac-secretariat.philgeps.index')" class="philgeps-filter-toolbar">
            <div class="user-search">
                <label for="philgeps-search">Search records</label>
                <input id="philgeps-search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Reference number or project title">
            </div>
            <div class="user-search">
                <label for="philgeps-status">Status</label>
                <select id="philgeps-status" name="status">
                    <option value="">All statuses</option>
                    @foreach ([
                        'pending_posting' => 'Pending Posting', 'posted' => 'Posted',
                        'closing_soon' => 'Closing Soon', 'closed' => 'Closed', 'cancelled' => 'Cancelled',
                    ] as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($filters['status'] === $statusKey)>{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button type="submit">Apply</button>
                <a href="{{ route('bac-secretariat.philgeps.index') }}">Clear</a>
            </div>
        </x-document-filter-card>

        <div class="table-scroll">
            <table class="user-management-table philgeps-record-table">
                <thead>
                    <tr>
                        <th>PhilGEPS Reference</th>
                        <th>Project Title</th>
                        <th>Related PaperTrail Record</th>
                        <th>Posting Date</th>
                        <th>Closing Date and Time (PHT)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($postings as $posting)
                        @php($statusKey = $posting->monitoringStatus($now))
                        <tr>
                            <td><strong>{{ $posting->philgeps_reference_number ?: 'Not assigned yet' }}</strong></td>
                            <td>{{ $posting->project_title }}</td>
                            <td>{{ $posting->relatedDocumentNumber() ?: 'Linked procurement record' }}</td>
                            <td>{{ $posting->posting_date?->format('d M Y') ?: '—' }}</td>
                            <td>{{ $posting->closing_at?->copy()->setTimezone('Asia/Manila')->format('d M Y, h:i A') ?: '—' }}</td>
                            <td><span class="philgeps-status-badge {{ $statusKey }}">{{ $posting->monitoringStatusLabel($now) }}</span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('bac-secretariat.philgeps.show', $posting) }}" title="View PhilGEPS record" aria-label="View PhilGEPS record"><x-papertrail.icon name="view" /></a>
                                    <a href="{{ route('bac-secretariat.philgeps.edit', $posting) }}" title="Edit PhilGEPS record" aria-label="Edit PhilGEPS record"><x-papertrail.icon name="edit" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <strong>No PhilGEPS records yet</strong>
                                    <p>Choose “Record Posting” after posting a notice manually on PhilGEPS.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($postings->hasPages())
            <div class="pagination-wrap">{{ $postings->links('vendor.pagination.papertrail') }}</div>
        @endif
    </section>
@endsection
