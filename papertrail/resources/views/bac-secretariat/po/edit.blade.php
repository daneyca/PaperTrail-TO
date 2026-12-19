@extends('layouts.dashboard')

@section('title', 'Edit Purchase Order | PaperTrail')

@section('content')
    <form method="POST" action="{{ route('bac-secretariat.purchase-orders.update', $po) }}" class="po-workspace po-editor-form"
        data-document-autosave data-autosave-scope="bac-secretariat.po" data-autosave-record="{{ $po->id }}"
        data-autosave-version="{{ $po->updated_at?->toIso8601String() }}" data-autosave-add-button="[onclick=&quot;addPurchaseOrderRow()&quot;]"
        data-autosave-load-url="{{ route('document-autosaves.show') }}" data-autosave-store-url="{{ route('document-autosaves.store') }}"
        data-autosave-delete-url="{{ route('document-autosaves.destroy') }}">
        @csrf
        @method('PATCH')

        <section class="po-toolbar no-print">
            <div>
                <strong>Edit Purchase Order</strong>
                <span>Edit directly inside the official LGU Purchase Order form.</span>
            </div>
            <a href="{{ route('bac-secretariat.purchase-orders.show', $po) }}">Back</a>
            <button type="submit" name="save_action" value="draft">Update</button>
            <button type="submit" name="save_action" value="submit" onclick="return confirm('Submit this Purchase Order?');">Submit</button>
            <button type="button" onclick="addPurchaseOrderRow()">Add Row</button>
            <button type="button" id="removeEmptyPoRowsBtn">Remove Empty Rows</button>
            <button type="button" onclick="printPurchaseOrderDocument()">Print</button>
        </section>

        @include('bac-secretariat.purchase-orders.partials.purchase-order-excel-form', [
            'po' => $po,
            'sourceDocument' => $sourceDocument,
            'mode' => 'edit',
        ])
    </form>
@endsection
