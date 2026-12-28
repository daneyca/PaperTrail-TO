@extends('layouts.dashboard')

@section('title', ($abstract->abstract_number ?? 'Abstract') . ' | PaperTrail')

@section('content')
    <section class="abstract-toolbar no-print">
        <div><strong>{{ $abstract->abstract_number ? 'Abstract '.$abstract->abstract_number : 'Abstract of Quotation' }}</strong><span>Tracking Number {{ $abstract->document_reference_number ?? 'Pending' }} &middot; {{ str($abstract->status)->replace('_', ' ')->title() }}</span></div>
        <a href="{{ route('bac-secretariat.abstracts.index') }}">Back</a>
        @if ($abstract->isEditable())
            <a href="{{ route('bac-secretariat.abstracts.edit', $abstract) }}">Edit</a>
        @endif
        <a href="{{ route('bac-secretariat.abstracts.print', $abstract) }}" target="_blank">Print</a>
        <x-ai.completeness-check-button
            document-type="abstract"
            :document-id="$abstract->id"
            :tracking-number="$abstract->document_reference_number"
            label="AI Check Abstract"
        />
        @if ($abstract->canSubmit())
            <form method="POST" action="{{ route('bac-secretariat.abstracts.submit', $abstract) }}" onsubmit="return confirm('Submit this Abstract?');">
                @csrf
                @method('PATCH')
                <button type="submit">Submit</button>
            </form>
        @endif
    </section>

    @if($errors->has('svp_review'))
        <div class="table-panel no-print" role="alert"><strong>Edit the Abstract to complete the SVP quotation checks.</strong>
        @foreach($errors->get('svp_review') as $message)<p>{{ $message }}</p>@endforeach</div>
    @endif
    @include('bac-secretariat.abstracts.partials.abstract-excel-form', [
        'abstract' => $abstract,
        'sourceDocument' => $abstract->sourcePrDocument,
        'sourceRfq' => $abstract->sourceRfq,
        'sourceResolution' => $abstract->sourceBacResolution,
        'mode' => 'show',
    ])

    <x-documents.attachments-panel
        :document="$abstract"
        document-type="abstract"
        :can-upload="$abstract->isEditable()"
        title="Abstract Supporting Documents"
    />

    @include('partials.svp-related-documents', ['source' => $abstract, 'context' => 'bac-secretariat'])
@endsection
