<?php

namespace App\Services;

use App\Models\InspectionAcceptanceRecord;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ProcurementReadinessService
{
    /** These are existing workflow requirements, not a legal compliance certification. */
    public function rfqInvitation(Rfq $rfq): array
    {
        $workflow = app(RfqSupplierWorkflowService::class);
        $rfq->load('items');

        return [
            'control' => $this->check('Official RFQ number and date', $rfq->isControlled(),
                'The Procurement Controller must assign the official RFQ number and date, and the RFQ must remain active.'),
            'signature' => $this->check('Procurement officer signature on the current RFQ', $workflow->officerSignatureIsCurrent($rfq),
                'The procurement officer must sign the current RFQ. Changes to the signed content require review.'),
            'items' => $this->check('Complete item descriptions and quantities', $rfq->items->isNotEmpty()
                && $rfq->items->every(fn ($item) => filled($item->description) && (float) $item->quantity > 0 && (float) $item->quantity <= 1000000),
                'Add at least one item. Each item needs a description and a quantity greater than zero and no more than 1,000,000.'),
        ];
    }

    public function purchaseOrderRouting(PurchaseOrder $order): array
    {
        $checks = [
            'stage' => $this->check('PO ready for signature requests', $order->status === PurchaseOrder::STATUS_SUBMITTED,
                'The PO must finish procurement control before requesting signatures. An already routed PO cannot be sent again.'),
            'number' => $this->check('Official PO number and date', filled($order->po_number) && filled($order->po_date),
                'The Procurement Controller must assign the official PO number and date first.'),
        ];
        foreach (['MO-001' => 'Mayor', 'ACC-001' => 'Municipal Accountant'] as $account => $label) {
            $checks[$account] = $this->check($label.' account available', $this->activeAccount($account),
                'The assigned '.$label.' account must be active before requesting signatures.');
        }
        if ($order->source_rfq_supplier_quotation_id) {
            $quote = app(PurchaseOrderSupplierService::class)->quotation($order->sourceAbstract, $order->supplier_name);
            $checks['quotation'] = $this->check('Linked supplier quotation still verified',
                (int) $quote?->id === (int) $order->source_rfq_supplier_quotation_id,
                'The linked supplier quotation is no longer verified. Review the PO supplier before requesting signatures.');
        }

        return $checks;
    }

    public function inspectionRouting(InspectionAcceptanceRecord $record): array
    {
        $checks = [
            'editable' => $this->check('Report ready for signature requests', ! app(InspectionSignatureWorkflowService::class)->isLocked($record),
                'This report is already routed or signed. Use Revise Report before making changes.'),
            'inspection_date' => $this->check('Inspection date recorded', $record->exists && filled($record->inspection_date),
                'Enter the inspection date before requesting signatures.'),
            'acceptance_date' => $this->check('Date received recorded', $record->exists && filled($record->acceptance_date),
                'Enter the date received before requesting signatures.'),
        ];
        foreach (InspectionSignatureWorkflowService::SIGNERS as $slot => [$account]) {
            $label = match ($slot) {
                'inspection_officer' => 'Inspection officer',
                'inspection_chair' => 'Inspection chair',
                'acceptance_officer' => 'Acceptance officer',
            };
            $checks[$slot] = $this->check($label.' account available', $this->activeAccount($account),
                'The assigned '.$label.' account must be active before requesting signatures.');
        }

        return $checks;
    }

    public function rfqSections(Rfq $rfq): array
    {
        return [['title' => 'Before creating supplier links', 'checks' => $this->rfqInvitation($rfq)]];
    }

    public function purchaseOrderSections(PurchaseOrder $order): array
    {
        $sections = [];
        if (in_array($order->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_RETURNED,
            PurchaseOrder::STATUS_PENDING_CONTROL, PurchaseOrder::STATUS_SUBMITTED], true)) {
            $sections[] = ['title' => 'Before requesting signatures', 'checks' => $this->purchaseOrderRouting($order)];
        }
        $slots = app(PurchaseOrderSignatureWorkflowService::class)->signatureSlots($order);
        $checks = [];
        foreach (['authorized_official' => 'Mayor signature', 'municipal_accountant' => 'Municipal Accountant signature'] as $slot => $label) {
            $checks[$slot] = $this->check($label, $slots->has($slot), 'Awaiting the '.$label.'.');
        }
        $sections[] = ['title' => 'For internal PO approval', 'checks' => $checks,
            'note' => 'Supplier acceptance (Conforme) is recorded separately in Supplier Signing Link.'];

        return $sections;
    }

    public function inspectionSections(InspectionAcceptanceRecord $record, PurchaseOrder $order): array
    {
        $workflow = app(InspectionSignatureWorkflowService::class);
        $sections = [];
        if (! $workflow->isLocked($record)) {
            $sections[] = ['title' => 'Before requesting signatures', 'checks' => $this->inspectionRouting($record)];
        }
        $slots = $record->exists ? $workflow->slots($record) : collect();
        $checks = ['saved' => $this->check('Inspection report saved', $record->exists, 'Save the inspection report first.')];
        foreach (['inspection_officer' => 'Inspection officer', 'inspection_chair' => 'Inspection chair', 'acceptance_officer' => 'Acceptance officer'] as $slot => $label) {
            $checks[$slot] = $this->check($label.' signature on the current report', $slots->has($slot),
                'Awaiting the '.$label.' signature on the current report. A revised report needs new signatures.');
        }
        $checks['fully_signed'] = $this->check('All three signatures verified together', $record->exists && $workflow->isFullySigned($record),
            'All three assigned accounts must sign the same current report before acceptance or completion.');
        $checks['po_stage'] = $this->check('PO at an inspection or acceptance stage', in_array($order->status, [
            PurchaseOrder::STATUS_SUBMITTED, PurchaseOrder::STATUS_ISSUED, PurchaseOrder::STATUS_FORWARDED_TO_SUPPLIER,
            PurchaseOrder::STATUS_FUND_CERTIFIED, PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_COMPLETED,
        ], true), 'This PO is not at an inspection or acceptance stage. Review its status first.');
        $sections[] = ['title' => 'Before acceptance or completion', 'checks' => $checks];

        return $sections;
    }

    public function missingMessages(array $checks): array
    {
        return array_values(array_map(fn ($check) => $check['message'],
            array_filter($checks, fn ($check) => ! $check['complete'])));
    }

    public function assertReady(array $checks, string $field): void
    {
        if ($messages = $this->missingMessages($checks)) {
            throw ValidationException::withMessages([$field => $messages]);
        }
    }

    private function activeAccount(string $account): bool
    {
        $user = User::where('user_id', $account)->where('status', User::STATUS_ACTIVE)->first();

        return $user && $user->loginAccount()->isActive();
    }

    private function check(string $label, bool $complete, string $message): array
    {
        return compact('label', 'complete', 'message');
    }
}
