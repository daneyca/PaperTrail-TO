@extends('layouts.dashboard')

@section('title', 'Abstract | PaperTrail')

@section('content')
    @php
        $activeStatus = $filters['status'] ?? request('status');
    @endphp

    <section class="dashboard-hero admin-users-hero">
        <div>
            <p class="eyebrow">Head Office</p>
            <h1>Abstract</h1>
            <p>Prepare Abstract of Quotations/Canvass documents after RFQ and BAC Resolution.</p>
        </div>
    </section>

    <section class="stat-grid stat-grid-modern head-office-summary-grid" aria-label="Abstract summary">
        <x-dashboard.stat-card href="{{ route('head-office.abstracts.index', ['status' => 'draft']) }}" value="{{ $summary['draft'] }}" label="Draft" accent="gold" class="{{ $activeStatus === 'draft' ? 'is-filter-active' : '' }}" />
        <x-dashboard.stat-card href="{{ route('head-office.abstracts.index', ['status' => 'submitted']) }}" value="{{ $summary['submitted'] }}" label="Submitted" accent="blue" class="{{ $activeStatus === 'submitted' ? 'is-filter-active' : '' }}" />
        <x-dashboard.stat-card href="{{ route('head-office.abstracts.index', ['status' => 'ready_for_po']) }}" value="{{ $summary['ready_for_po'] }}" label="Ready for PO" accent="green" class="{{ $activeStatus === 'ready_for_po' ? 'is-filter-active' : '' }}" />
        <x-dashboard.stat-card href="{{ route('head-office.abstracts.index', ['status' => 'returned']) }}" value="{{ $summary['returned'] }}" label="Returned" accent="red" class="{{ $activeStatus === 'returned' ? 'is-filter-active' : '' }}" />
    </section>

    @if (auth()->user()->canManageSvpDocuments() && ($readyAbstractSources ?? collect())->isNotEmpty())
        <section class="table-panel" aria-label="Ready for Abstract sources">
            <div class="compact-list-header">
                <div>
                    <p class="eyebrow">Ready for Abstract</p>
                    <h2>RFQs ready for Abstract creation</h2>
                    <span>Completed RFQs appear here before an Abstract record is created.</span>
                </div>
                <span class="status-pill status-ready_for_abstract">{{ $readyAbstractSources->count() }} Ready</span>
            </div>

            <div class="table-scroll">
                <table class="user-management-table">
                    <thead>
                        <tr>
                            <th>RFQ No.</th>
                            <th>Source PR</th>
                            <th>Purpose</th>
                            <th>ABC</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($readyAbstractSources as $source)
                            @php($sourcePr = $source->sourcePrDocument)
                            <tr>
                                <td class="nowrap">{{ $source->rfq_number ?? 'Draft RFQ' }}</td>
                                <td class="nowrap">{{ $sourcePr?->pr_no ?? $sourcePr?->tracking_number ?? 'N/A' }}</td>
                                <td>{{ str($source->purpose ?? $sourcePr?->title ?? 'Untitled RFQ source')->limit(90) }}</td>
                                <td class="nowrap">PHP {{ number_format((float) ($source->abc_amount ?? $sourcePr?->total_amount), 2) }}</td>
                                <td><span class="status-pill status-ready_for_abstract">Ready for Abstract</span></td>
                                <td>
                                    <a class="dashboard-action" href="{{ route('head-office.abstracts.create', ['source_rfq_id' => $source->id]) }}">Create Abstract</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="table-panel" aria-label="Abstracts">
        <x-document-filter-card :action="route('head-office.abstracts.index')">
            <div class="user-search">
                <label for="abstract-search">Search Abstracts</label>
                <input id="abstract-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Tracking number, project, office, or supplier">
            </div>
            <div class="user-filter">
                <label for="fiscal-year">Fiscal Year</label>
                <select id="fiscal-year" name="fiscal_year">
                    <option value="">All years</option>
                    @foreach ($fiscalYears as $year)
                        <option value="{{ $year }}" @selected((string) ($filters['fiscal_year'] ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div class="user-filter">
                <label for="status-filter">Status</label>
                <select id="status-filter" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="user-filter"><label for="date-from">Date From</label><input id="date-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}"></div>
            <div class="user-filter"><label for="date-to">Date To</label><input id="date-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}"></div>
            <div class="filter-actions"><button type="submit">Apply</button><a href="{{ route('head-office.abstracts.index') }}">Clear</a></div>
        </x-document-filter-card>

        <div class="table-scroll">
            <table class="user-management-table">
                <thead>
                    <tr>
                        <th>Tracking Number</th>
                        <th>Project Name</th>
                        <th>Implementing Office</th>
                        <th>ABC</th>
                        <th>Lowest Supplier</th>
                        <th>Lowest Total Amount</th>
                        <th>Status</th>
                        <th>Prepared By</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($abstracts as $abstract)
                        <tr>
                            <td class="nowrap">{{ $abstract->document_reference_number ?? 'Pending' }}@if (filled($abstract->abstract_number))<small class="d-block">Abstract No. {{ $abstract->abstract_number }}</small>@endif</td>
                            <td>{{ str($abstract->project_name ?? 'Untitled Abstract')->limit(72) }}</td>
                            <td>{{ $abstract->implementing_office ?? 'N/A' }}</td>
                            <td class="nowrap">PHP {{ number_format((float) $abstract->abc_amount, 2) }}</td>
                            <td>{{ $abstract->lowest_supplier_name ?? 'N/A' }}</td>
                            <td class="nowrap">{{ $abstract->lowest_total_amount === null ? '—' : 'PHP '.number_format((float) $abstract->lowest_total_amount, 2) }}</td>
                            <td><span class="status-pill status-{{ $abstract->status }}">{{ str($abstract->status)->replace('_', ' ')->title() }}</span></td>
                            <td>{{ $abstract->preparedBy?->name ?? 'N/A' }}</td>
                            <td class="nowrap">{{ $abstract->updated_at?->format('M d, Y') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('head-office.abstracts.show', $abstract) }}">View</a>
                                    @if (auth()->user()->canManageSvpDocuments() && $abstract->isEditable())
                                        <a href="{{ route('head-office.abstracts.edit', $abstract) }}">Continue Editing</a>
                                    @endif
                                    <a href="{{ route('head-office.abstracts.print', $abstract) }}" target="_blank">Print</a>
                                    @if (auth()->user()->canManageSvpDocuments() && $abstract->canSubmit())
                                        <form method="POST" action="{{ route('head-office.abstracts.submit', $abstract) }}" onsubmit="return confirm('Submit this Abstract?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit">Submit</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty-state"><strong>No Abstracts yet</strong><p>Abstracts prepared by Head Office will appear here.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($abstracts->hasPages())
            <div class="pagination-wrap">{{ $abstracts->appends(request()->query())->links('vendor.pagination.papertrail') }}</div>
        @endif
    </section>
@endsection
