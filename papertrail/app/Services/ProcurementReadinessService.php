<?php

namespace App\Services;

use App\Models\DocumentAttachment;
use App\Models\InspectionAcceptanceRecord;
use App\Models\SvpPostingRecord;
use App\Models\SvpProcurementChain;
use Illuminate\Support\Facades\Storage;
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
            ...app(PoChecklist::class)->checks($order),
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

    /** Internal evidence requirements for an assigned posting task. */
    public function postingEvidence(SvpProcurementChain $chain, ?SvpPostingRecord $posting): array
    {
        $today = now('Asia/Manila')->toDateString();
        $start = $posting?->posting_date?->toDateString();
        $end = $posting?->closing_date?->toDateString();
        $linked = $posting && $chain->source_pr_document_id
            && (int) $posting->svp_procurement_chain_id === (int) $chain->id
            && (int) $posting->source_pr_document_id === (int) $chain->source_pr_document_id;
        $validProof = $linked && $posting->attachments()
            ->where('status', DocumentAttachment::STATUS_ACTIVE)
            ->where('document_section', 'posting_evidence')
            ->get()->contains(function (DocumentAttachment $file) {
                if ($file->storageDisk() !== 'local' || ! $file->file_path || ! $file->file_hash) {
                    return false;
                }
                $path = Storage::disk('local')->path($file->file_path);

                return is_file($path) && is_readable($path) && filesize($path) > 0
                    && hash_equals($file->file_hash, (string) hash_file('sha256', $path));
            });

        return [
            'link' => $this->check('Posting linked to this PR', $linked, 'Check the posting and PR link.'),
            'budget' => $this->check('Posting amount matches the task', $posting && (string) $posting->approved_budget === (string) $chain->total_amount,
                'Review the posting budget against the assigned task.'),
            'dates' => $this->check('Posting and closing dates', $start && $end && $start <= $today && $end >= $start
                && ($posting->status !== SvpPostingRecord::STATUS_CLOSED || $end <= $today),
                'Enter the actual posting date and a valid closing date. A future closing date cannot be marked closed.'),
            'platform' => $this->check('Platform and reference', filled($posting?->posting_platform)
                && (! str_contains(strtolower($posting->posting_platform), 'philgeps') || filled($posting->philgeps_reference_number)),
                'Enter the platform and, for PhilGEPS, its reference number.'),
            'proof' => $this->check('Stored proof matches its upload', $validProof,
                'Use Proof of posting to attach a readable original file. General attachments do not count.'),
        ];
    }

    /** Compare both regimes without treating a PR creation date as the date of publication. */
    public function svpPostingComparison(SvpProcurementChain $chain): array
    {
        if (! in_array(strtolower(trim((string) $chain->procurement_mode)), ['svp', 'small value procurement'], true)
            || ! $chain->sourcePrDocument || $chain->total_amount <= 0
            || (string) $chain->sourcePrDocument->total_amount !== (string) $chain->total_amount) {
            return ['Review required' => 'Confirm the procurement method and reconcile the PR amount before comparing posting rules.'];
        }

        $posting = $chain->latestPostingRecord;
        $start = $posting?->posting_date;
        $end = $posting?->closing_date;
        $comparison = [];
        foreach (['RA 9184, Annex H, IV(E)' => 50000, 'RA 12009, IRR 34.3(b)' => 200000] as $law => $limit) {
            $comparison[$law] = match (true) {
                $chain->total_amount <= $limit => 'Within the posting exemption for this amount.',
                ! $start || ! $end => 'Posting required under this rule. Check the publication evidence and missing dates.',
                $end->lt($start->copy()->addDays(2)) => 'The recorded range covers fewer than three calendar dates. Review the publication period.',
                default => 'Check proof of three calendar days of publication across the applicable channels.',
            };
        }

        return $comparison;
    }

    public function svpReview(SvpProcurementChain $chain): array
    {
        $pr = $chain->sourcePrDocument;
        $checks = [
            'pr' => $this->check('PR number and date', filled($pr?->pr_no) && filled($pr?->pr_date),
                'Confirm the official PR number and date.'),
        ];
        if ($chain->latestPostingRecord || $chain->total_amount > SvpChainService::POSTING_MIN_AMOUNT) {
            $checks += $this->postingEvidence($chain, $chain->latestPostingRecord);
            $checks['history'] = $this->check('Posting release history', $pr && $pr->routingHistories->contains(
                fn ($row) => $row->action === 'SVP Posting Completed' && $row->status_to === \App\Models\ProcurementDocument::STATUS_READY_FOR_RFQ
                    && $row->action_by_user_id && $row->action_at
            ), 'Check the posting release, responsible account and timestamp.');
        }
        if ($chain->rfq_id) {
            $checks['rfq'] = $this->check('RFQ linked to this PR', $pr && (int) $chain->rfq?->source_pr_document_id === (int) $pr->id,
                'Review the source PR on the RFQ.');
        }
        if ($chain->abstract_id) {
            $checks['abstract'] = $this->check('Abstract linked to this RFQ', $chain->rfq && (int) $chain->abstract?->source_rfq_id === (int) $chain->rfq_id,
                'Review the RFQ used for the abstract.');
        }
        if ($chain->purchase_order_id) {
            $checks['order'] = $this->check('PO linked to this PR and abstract', $pr && $chain->abstract
                && (int) $chain->purchaseOrder?->source_pr_document_id === (int) $pr->id
                && (int) $chain->purchaseOrder?->source_abstract_id === (int) $chain->abstract_id,
                'Review the PO source documents or document the applicable alternative route.');
        }
        if ($chain->inspection_id) {
            $checks['inspection'] = $this->check('Inspection linked to this PO', $chain->purchaseOrder
                && (int) $chain->inspection?->purchase_order_id === (int) $chain->purchase_order_id,
                'Review the PO used for the inspection.');
        }

        return $checks;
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
