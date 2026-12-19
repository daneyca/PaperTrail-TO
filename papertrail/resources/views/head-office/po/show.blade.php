@extends('layouts.dashboard')

@section('title', ($po->po_number ?? 'Purchase Order') . ' | PaperTrail')

@section('content')
    <section class="po-toolbar no-print">
        <div>
            <strong>{{ $po->po_number ? 'Purchase Order '.$po->po_number : 'Purchase Order Draft' }}</strong>
            <span>Tracking Number {{ $po->document_reference_number ?? 'Pending' }} &middot; {{ str($po->status)->replace('_', ' ')->title() }}{{ $po->sourcePrDocument?->tracking_number ? ' - Source PR '.$po->sourcePrDocument->tracking_number : '' }}</span>
        </div>
        <a href="{{ route('head-office.purchase-orders.index') }}">Back</a>
        @if (auth()->user()->canManageSvpDocuments() && $po->isEditable())
            <a href="{{ route('head-office.purchase-orders.edit', $po) }}">Edit</a>
        @endif
        <x-ai.completeness-check-button
            document-type="purchase_order"
            :document-id="$po->id"
            :tracking-number="$po->po_number"
        />
        <a href="{{ route('head-office.purchase-orders.print', $po) }}" target="_blank">Print</a>
        @if (auth()->user()->canManageSvpDocuments() && $po->canSubmit())
            <form method="POST" action="{{ route('head-office.purchase-orders.submit', $po) }}" onsubmit="return confirm('Submit this Purchase Order?');">
                @csrf
                @method('PATCH')
                <button type="submit">Submit</button>
            </form>
        @endif
        @if (auth()->user()->canManageSvpDocuments() && $po->status === \App\Models\PurchaseOrder::STATUS_SUBMITTED)
            <form method="POST" action="{{ route('head-office.purchase-orders.submit-for-signatures', $po) }}" onsubmit="return confirm('Send this Purchase Order to all signatories?');">
                @csrf
                @method('PATCH')
                <button type="submit">Submit for Signatures</button>
            </form>
        @endif
    </section>

    <x-documents.requirements-panel :sections="app(\App\Services\ProcurementReadinessService::class)->purchaseOrderSections($po)" />

    @if ($supplierSignatureRequest)
        <section class="dashboard-widget widget-wide no-print">
            <div class="widget-heading">
                <div>
                    <p class="eyebrow">Supplier Conforme</p>
                    <h2>Supplier Signing Link</h2>
                    <p>Status: {{ $supplierSignatureRequest->statusLabel() }}</p>
                    <p>{{ $supplierSignatureRequest->signatory_name ?: $supplierSignatureRequest->supplier_name }}{{ $supplierSignatureRequest->supplier_contact ? ' · '.$supplierSignatureRequest->supplier_contact : '' }}</p>
                    @if ($po->supplier_tin)<p>TIN: {{ $po->supplier_tin }}</p>@endif
                </div>
                <a href="{{ $supplierSignatureRequest->publicUrl() }}" target="_blank" rel="noopener">Open Supplier Link</a>
            </div>
            @if ($supplierSignatureRequest->isOpenForSupplier())
                <label>Copy this private PO signing link and send it to the supplier.
                    <input type="text" value="{{ $supplierSignatureRequest->publicUrl() }}" readonly onclick="this.select()" style="width:100%" aria-label="Private PO signing link">
                </label>
                <p>The supplier signs the PO separately. The RFQ signature is kept with the quotation.</p>
            @endif
        </section>
    @endif

    @include('head-office.purchase-orders.partials.purchase-order-excel-form', [
        'po' => $po,
        'sourceDocument' => $po->sourcePrDocument,
        'mode' => 'show',
        'signatureSlots' => $signatureSlots,
        'supplierSignatureRequest' => $supplierSignatureRequest,
    ])

    <x-documents.attachments-panel
        :document="$po"
        document-type="purchase_order"
        :can-upload="auth()->user()->canManageSvpDocuments() && $po->isEditable()"
        title="Supporting Documents"
    />

    @include('partials.svp-related-documents', ['source' => $po, 'context' => 'head-office'])

    <section class="dashboard-widget widget-wide no-print">
        <div class="widget-heading"><div><p class="eyebrow">Routing History</p><h2>PO Movement</h2></div></div>
        <ol class="routing-timeline">
            @forelse ($po->procurementDocument?->routingHistories ?? [] as $history)
                <li>
                    <strong>{{ $history->action }}</strong>
                    <span>{{ $history->action_at?->format('M d, Y h:i A') }} by {{ $history->actionBy?->name ?? 'System' }}</span>
                    <p>{{ $history->fromOffice?->name ?? 'N/A' }} to {{ $history->toOffice?->name ?? 'N/A' }} &middot; {{ str($history->status_from ?? 'new')->replace('_', ' ')->title() }} to {{ str($history->status_to)->replace('_', ' ')->title() }}</p>
                    @if ($history->comments)<p>{{ $history->comments }}</p>@endif
                </li>
            @empty
                <li><strong>No PO routing history yet</strong><span>Submit this Purchase Order to record movement.</span></li>
            @endforelse
        </ol>
    </section>
@endsection
