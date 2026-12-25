@extends('layouts.dashboard')

@section('title', 'My Activity | PaperTrail')

@section('content')
    <section class="dashboard-hero admin-users-hero notifications-header">
        <div>
            <p class="eyebrow">Personal audit trail</p>
            <h1>My Activity</h1>
            <p>{{ $user->name }} · {{ $user->user_id }} · Philippine Standard Time (PHT)</p>
        </div>
        <a class="dashboard-action secondary-action" href="{{ route('profile.show') }}">Back to Profile</a>
    </section>

    <section class="table-panel notification-filter-panel" aria-label="Activity filters">
        <x-navbar-filter-form :action="route('profile.activity')" label="My Activity">
            <div class="user-search">
                <label for="activity-search">Search activity</label>
                <input id="activity-search" name="search" type="search" placeholder="Tracking number, action or module">
            </div>
            <div class="user-filter">
                <label for="activity-from">Date From</label>
                <input id="activity-from" name="date_from" type="date">
            </div>
            <div class="user-filter">
                <label for="activity-to">Date To</label>
                <input id="activity-to" name="date_to" type="date">
            </div>
        </x-navbar-filter-form>
    </section>

    <section class="table-panel notification-list-panel">
        <div class="panel-heading">
            <h2>{{ number_format($activities->total()) }} {{ Str::plural('activity record', $activities->total()) }}</h2>
        </div>
        @forelse ($activities as $activity)
            <article class="profile-activity-row">
                <strong>{{ $activity->action }}</strong>
                <span>
                    {{ $activity->module }}
                    <b class="severity-badge severity-{{ $activity->severity }}">{{ ucfirst($activity->severity ?? 'info') }}</b>
                    {{ $activity->philippine_timestamp?->format('M d, Y h:i:s A') }} PHT
                </span>
                @if ($activity->tracking_number || $activity->document_reference_number)
                    <strong>{{ collect([$activity->tracking_number, $activity->document_reference_number])->filter()->unique()->join(' · ') }}</strong>
                @endif
                @if ($activity->description)
                    <p>{{ $activity->description }}</p>
                @endif
            </article>
        @empty
            <div class="empty-state">
                <strong>No activity found.</strong>
                <a href="{{ route('profile.activity') }}">Clear filters</a>
            </div>
        @endforelse
        @if ($activities->hasPages())
            <div class="pagination-wrap">{{ $activities->links('vendor.pagination.papertrail') }}</div>
        @endif
    </section>
@endsection
