@extends('layouts.dashboard')

@section('title', 'Edit RFQ | PaperTrail')

@section('content')
    <form method="POST" action="{{ route('bac-secretariat.rfqs.update', $rfq) }}" class="rfq-editor-form"
        data-document-autosave data-autosave-scope="bac-secretariat.rfq" data-autosave-record="{{ $rfq->id }}"
        data-autosave-version="{{ $rfq->updated_at?->toIso8601String() }}" data-autosave-add-button="[onclick=&quot;addRfqRow()&quot;]"
        data-autosave-load-url="{{ route('document-autosaves.show') }}" data-autosave-store-url="{{ route('document-autosaves.store') }}"
        data-autosave-delete-url="{{ route('document-autosaves.destroy') }}">
        @csrf
        @method('PATCH')
        <section class="rfq-toolbar no-print">
            <div><strong>Edit RFQ</strong><span>Edit directly inside the official RFQ form.</span></div>
            <a href="{{ route('bac-secretariat.rfqs.show', $rfq) }}">Back</a>
            <button type="submit" name="save_action" value="draft">Update</button>
            <button type="submit" name="save_action" value="submit" onclick="return confirm('Submit this RFQ?');">Submit</button>
            <button type="button" onclick="addRfqRow()">Add Row</button>
            <button type="button" onclick="removeEmptyRfqRows()">Remove Empty Rows</button>
            <button type="button" onclick="printRfqDocument()">Print</button>
        </section>

        @include('bac-secretariat.rfqs.partials.rfq-excel-form', [
            'rfq' => $rfq,
            'sourceDocument' => $sourceDocument,
            'sourceResolution' => $sourceResolution,
            'mode' => 'edit',
        ])
    </form>
@endsection
