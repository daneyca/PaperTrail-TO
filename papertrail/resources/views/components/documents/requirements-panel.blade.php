@props(['sections'])

@once
    <link rel="stylesheet" href="{{ asset('css/procurement-requirements.css') }}?v={{ filemtime(public_path('css/procurement-requirements.css')) }}">
@endonce

<section {{ $attributes->class(['table-panel', 'procurement-requirements', 'no-print']) }} aria-label="Requirements before proceeding">
    <div class="procurement-requirements-heading">
        <h2>Requirements before proceeding</h2>
        <p>These checks update automatically from the saved document and its signatures.</p>
    </div>
    @foreach ($sections as $section)
        @php $completed = collect($section['checks'])->where('complete', true)->count(); @endphp
        <div class="procurement-requirements-group">
            <div class="procurement-requirements-title">
                <h3>{{ $section['title'] }}</h3>
                <span>{{ $completed }} of {{ count($section['checks']) }} complete</span>
            </div>
            <ul class="procurement-requirements-list">
                @foreach ($section['checks'] as $check)
                    <li>
                        <div class="procurement-requirements-row">
                            <strong>{{ $check['label'] }}</strong>
                            <span class="procurement-requirement-status {{ $check['complete'] ? 'is-complete' : 'needs-attention' }}">{{ $check['complete'] ? 'Complete' : 'Needs attention' }}</span>
                        </div>
                        @unless ($check['complete'])<p>{{ $check['message'] }}</p>@endunless
                    </li>
                @endforeach
            </ul>
            @if (! empty($section['note']))<p class="procurement-requirements-note">{{ $section['note'] }}</p>@endif
        </div>
    @endforeach
</section>
