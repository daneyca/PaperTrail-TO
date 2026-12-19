<?php

namespace Tests\Feature;

use App\Models\BacResolution;
use App\Models\DocumentApproval;
use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementControllerDocumentControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pr_uses_the_assigned_signer_and_refreshes_the_name_when_the_role_changes(): void
    {
        $officeHead = User::where('user_id', 'MCR-001')->firstOrFail();
        $budget = User::where('user_id', 'MBO-001')->firstOrFail();
        $budget->update(['document_printed_name' => 'Assigned Budget Officer']);
        $payload = ['fiscal_year' => 2026, 'purpose' => 'PR signer assignment', 'form_action' => 'save_draft',
            'signatories' => ['approved' => ['printed_name' => 'Typed instead']]];
        $this->actingAs($officeHead)->post(route('head-office.pr.store'), $payload)->assertSessionHasNoErrors();
        $pr = ProcurementDocument::where('purpose', $payload['purpose'])->firstOrFail();
        $this->assertSame('Rod Ivan Cuares Pano', $pr->approved_by_name);
        $this->get(route('head-office.pr.show', $pr))->assertOk()->assertSee('Rod Ivan Cuares Pano');
        $payload['signatories']['approved']['designation'] = 'Municipal Budget Officer';
        $this->patch(route('head-office.pr.update', $pr), $payload)->assertSessionHasNoErrors();
        $this->assertSame('Assigned Budget Officer', $pr->refresh()->approved_by_name);
        $this->assertSame('Assigned Budget Officer', $pr->pr_signatories['approved']['printed_name']);
    }

    public function test_approved_pr_rejects_a_direct_update_and_preserves_content_and_approval_history(): void
    {
        $owner = User::where('user_id', 'MCR-001')->firstOrFail();
        $pr = ProcurementDocument::create([
            'tracking_number' => 'TEST-APPROVED-PR-EDIT-LOCK-001',
            'document_reference_number' => 'TEST-APPROVED-PR-EDIT-LOCK-001',
            'document_type' => 'PR',
            'title' => 'Original approved test PR',
            'purpose' => 'TEST ONLY - preserve the approved PR content',
            'fiscal_year' => 2026,
            'fund_cluster' => 'General Fund',
            'total_amount' => 1.00,
            'submitting_office_id' => $owner->office_id,
            'prepared_by_user_id' => $owner->id,
            'submitted_by_user_id' => $owner->id,
            'status' => ProcurementDocument::STATUS_READY_FOR_PO,
            'approval_status' => DocumentApproval::STATUS_APPROVED,
            'approval_decision' => DocumentApproval::DECISION_APPROVED,
            'approved_at' => now(),
        ]);

        $approval = DocumentApproval::create([
            'procurement_document_id' => $pr->id,
            'approval_status' => DocumentApproval::STATUS_APPROVED,
            'decision' => DocumentApproval::DECISION_APPROVED,
            'remarks' => 'TEST ONLY - integrity lock test',
            'completed_at' => now(),
        ]);
        $routing = $pr->routingHistories()->create([
            'action' => 'TEST ONLY - approved PR setup',
            'status_from' => ProcurementDocument::STATUS_UNDER_APPROVAL,
            'status_to' => ProcurementDocument::STATUS_READY_FOR_PO,
            'comments' => 'TEST ONLY - not an official approval',
            'action_at' => now(),
        ]);

        $approval = $approval->fresh();
        $routing = $routing->fresh();
        $originalApprovalRecord = $approval->getAttributes();
        $originalRoutingRecord = $routing->getAttributes();
        $originalContent = $pr->only(['title', 'purpose', 'total_amount', 'status', 'approval_status', 'approval_decision']);
        $approvalCount = DocumentApproval::where('procurement_document_id', $pr->id)->count();
        $routingCount = $pr->routingHistories()->count();

        $this->actingAs($owner)
            ->get(route('status-tracking.show', [
                'type' => 'procurement_document',
                'document' => $pr,
                'view' => 'hierarchy',
            ]))
            ->assertOk()
            ->assertSee('TEST ONLY - approved PR setup');

        $this->actingAs($owner)
            ->patch(route('head-office.pr.update', $pr), [
                'title' => 'UNAUTHORIZED CHANGE - title',
                'purpose' => 'UNAUTHORIZED CHANGE - purpose',
                'total_amount' => '999999.99',
                'form_action' => 'save_draft',
            ])
            ->assertRedirect(route('head-office.pr.show', $pr))
            ->assertSessionHas('error', 'This Purchase Request can no longer be edited.');

        $this->assertSame($originalContent, $pr->fresh()->only(array_keys($originalContent)));
        $this->assertSame($approvalCount, DocumentApproval::where('procurement_document_id', $pr->id)->count());
        $this->assertSame($routingCount, $pr->routingHistories()->count());
        $approvalAfterUpdate = $approval->fresh()->getAttributes();
        $routingAfterUpdate = $routing->fresh()->getAttributes();
        ksort($originalApprovalRecord);
        ksort($approvalAfterUpdate);
        ksort($originalRoutingRecord);
        ksort($routingAfterUpdate);
        $this->assertSame($originalApprovalRecord, $approvalAfterUpdate);
        $this->assertSame($originalRoutingRecord, $routingAfterUpdate);
        $this->assertDatabaseHas('document_approvals', [
            'id' => $approval->id,
            'procurement_document_id' => $pr->id,
            'approval_status' => DocumentApproval::STATUS_APPROVED,
            'decision' => DocumentApproval::DECISION_APPROVED,
            'remarks' => 'TEST ONLY - integrity lock test',
        ]);
        $this->assertDatabaseHas('document_routing_histories', [
            'id' => $routing->id,
            'procurement_document_id' => $pr->id,
            'action' => 'TEST ONLY - approved PR setup',
            'status_to' => ProcurementDocument::STATUS_READY_FOR_PO,
        ]);
    }

    public function test_procurement_controller_assigns_rfq_and_po_control_details(): void
    {
        $controller = User::where('user_id', User::PROCUREMENT_CONTROLLER_USER_ID)->firstOrFail();
        $originator = User::where('user_id', 'MCR-001')->firstOrFail();

        $rfq = Rfq::create([
            'status' => Rfq::STATUS_PENDING_CONTROL,
            'document_html' => '<table><tr><td data-field="rfq_number">Old draft placeholder</td><td data-field="rfq_date"></td></tr></table>',
            'prepared_by_user_id' => $originator->id,
            'submitted_by_user_id' => $originator->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($controller)->get(route('pr-numbering.rfqs.show', $rfq))->assertOk()
            ->assertSee('RFQ number (automatic)')->assertDontSee('name="rfq_number"', false);
        $this->actingAs($controller)
            ->patch(route('pr-numbering.rfqs.assign', $rfq), [
                'rfq_number' => 'IGNORED-CLIENT-NUMBER',
                'rfq_date' => '2026-11-08',
            ])
            ->assertRedirect(route('pr-numbering.pending.index'));

        $this->assertDatabaseHas('rfqs', [
            'id' => $rfq->id,
            'rfq_number' => 'RFQ-2026-001',
            'rfq_date' => '2026-11-08',
            'status' => Rfq::STATUS_SUBMITTED,
            'control_assigned_by_user_id' => $controller->id,
        ]);

        $pr = ProcurementDocument::create([
            'document_type' => 'PR', 'title' => 'Office supplies', 'fiscal_year' => 2026, 'fund_cluster' => 'General Fund',
            'status' => ProcurementDocument::STATUS_READY_FOR_RFQ,
            'pr_no' => '101-2026-10-041', 'submitting_office_id' => $originator->office_id, 'submitted_by_user_id' => $originator->id,
        ]);
        $purchaseOrder = PurchaseOrder::create([
            'source_pr_document_id' => $pr->id,
            'fiscal_year' => 2026,
            'status' => PurchaseOrder::STATUS_PENDING_CONTROL,
            'total_amount' => 1500,
            'prepared_by_user_id' => $originator->id,
            'submitted_by_user_id' => $originator->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($controller)->get(route('pr-numbering.purchase-orders.show', $purchaseOrder))->assertOk()
            ->assertSee('General Fund (101)')->assertDontSee('name="po_number"', false);
        $this->actingAs($controller)
            ->patch(route('pr-numbering.purchase-orders.assign', $purchaseOrder), [
                'official_fund_code' => '401',
                'po_date' => '2026-11-08',
            ])
            ->assertRedirect(route('pr-numbering.pending.index'));

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'po_number' => '101-2026-11-001',
            'po_date' => '2026-11-08',
            'status' => PurchaseOrder::STATUS_SUBMITTED,
            'control_assigned_by_user_id' => $controller->id,
        ]);

        $this->assertDatabaseHas('procurement_documents', [
            'id' => $purchaseOrder->fresh()->procurement_document_id,
            'tracking_number' => $purchaseOrder->fresh()->procurementDocument->document_reference_number,
            'assigned_to_user_id' => $originator->id,
        ]);

        $this->assertStringStartsWith('PT-PO-', $purchaseOrder->fresh()->document_reference_number);
        $this->assertSame('101-2026-10-041', $pr->fresh()->pr_no);
        $this->actingAs($originator)->get(route('head-office.rfqs.print', $rfq))->assertOk()
            ->assertSeeText('RFQ-2026-001')->assertDontSeeText('Old draft placeholder');
        $this->get(route('head-office.purchase-orders.print', $purchaseOrder))->assertOk()
            ->assertSeeText('101-2026-11-001')->assertSeeText('101-2026-10-041');
        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_FORWARDED_TO_SUPPLIER]);

        $this->actingAs($controller)
            ->get(route('pr-numbering.assigned.index'))
            ->assertOk()
            ->assertSeeText('Controller Handoff')
            ->assertSeeText('Returned to Requesting Office')
            ->assertDontSeeText('Forwarded To Supplier');
    }

    public function test_rfq_series_continues_after_existing_numbers_and_restarts_each_year(): void
    {
        $staff = User::where('user_id', User::PROCUREMENT_CONTROLLER_USER_ID)->firstOrFail();
        $this->actingAs($staff);
        $defaults = ['prepared_by_user_id' => $staff->id, 'status' => Rfq::STATUS_PENDING_CONTROL];
        Rfq::create([...$defaults, 'rfq_number' => 'RFQ-2026-043']);
        $first = Rfq::create($defaults);
        $second = Rfq::create($defaults);
        foreach ([$first, $second] as $rfq) {
            $this->getJson(route('pr-numbering.rfqs.number-preview', [$rfq, 'rfq_date' => '2026-12-19']))
                ->assertOk()->assertJsonPath('number', 'RFQ-2026-044');
        }
        $this->assertDatabaseCount('official_number_counters', 0);
        foreach ([$first, $second] as $index => $rfq) {
            $this->patch(route('pr-numbering.rfqs.assign', $rfq), ['rfq_date' => '2026-12-19'])->assertSessionHasNoErrors();
            $this->assertSame('RFQ-2026-0'.(44 + $index), $rfq->fresh()->rfq_number);
        }
        $this->patch(route('pr-numbering.rfqs.assign', $first), ['rfq_date' => '2026-12-20'])->assertSessionHas('error');
        $nextYear = Rfq::create($defaults);
        $this->patch(route('pr-numbering.rfqs.assign', $nextYear), ['rfq_date' => '2027-01-04'])->assertSessionHasNoErrors();
        $this->assertSame('RFQ-2027-001', $nextYear->fresh()->rfq_number);
    }

    public function test_secretariat_submission_and_control_staff_share_the_same_number_registers(): void
    {
        $bac = User::where('user_id', 'BACSEC-003')->firstOrFail();
        $bac->forceFill(['must_change_password' => false])->save();
        $this->actingAs($bac);
        $officer = User::where('user_id', 'BACSEC-002')->firstOrFail();
        $officer->update(['document_printed_name' => 'Assigned Procurement Officer']);
        $this->post(route('bac-secretariat.rfqs.store'), [
            'save_action' => 'submit', 'rfq_number' => 'TYPED', 'rfq_date' => '2026-11-03',
            'document_text' => 'Office supplies', 'procurement_officer_user_id' => $officer->id, 'procurement_officer_name' => 'Typed name',
        ])->assertSessionHasNoErrors();
        $rfq = Rfq::where('prepared_by_user_id', $bac->id)->firstOrFail();
        $this->assertSame('RFQ-2026-001', $rfq->rfq_number);
        $this->assertSame('Assigned Procurement Officer', $rfq->procurement_officer_name);

        $this->post(route('bac-secretariat.purchase-orders.store'), [
            'save_action' => 'submit', 'po_number' => 'TYPED', 'po_date' => '2026-11-03', 'official_fund_code' => '401',
            'supplier_name' => 'Test Supplier', 'mode_of_procurement' => 'Small Value Procurement', 'total_amount' => '50',
            'items_json' => json_encode([['description' => 'Pens', 'quantity' => 1, 'unit' => 'box', 'unit_cost' => 50, 'total_cost' => 50]]),
        ])->assertSessionHasNoErrors();
        $order = PurchaseOrder::where('prepared_by_user_id', $bac->id)->firstOrFail();
        $this->assertSame('401-2026-11-001', $order->po_number);
        $this->assertSame('Rod Ivan Cuares Pano', $order->authorized_official_name);
        $this->get(route('bac-secretariat.purchase-orders.print', $order))->assertOk()->assertSeeText('Rod Ivan Cuares Pano');

        $controller = User::where('user_id', User::PROCUREMENT_CONTROLLER_USER_ID)->firstOrFail();
        $this->actingAs($controller);
        $pending = Rfq::create(['status' => Rfq::STATUS_PENDING_CONTROL, 'prepared_by_user_id' => $bac->id]);
        $this->getJson(route('pr-numbering.rfqs.number-preview', [$pending, 'rfq_date' => '2026-12-01']))
            ->assertOk()->assertJsonPath('number', 'RFQ-2026-002');
        $pendingPo = PurchaseOrder::create(['fiscal_year' => 2026, 'status' => PurchaseOrder::STATUS_PENDING_CONTROL, 'prepared_by_user_id' => $bac->id]);
        $this->getJson(route('pr-numbering.purchase-orders.number-preview', [$pendingPo, 'po_date' => '2026-12-01', 'official_fund_code' => '401']))
            ->assertOk()->assertJsonPath('number', '401-2026-12-002');
    }

    public function test_resolutions_keep_tracking_and_print_an_official_number_only_for_older_records(): void
    {
        $bac = User::where('user_id', 'BACSEC-003')->firstOrFail();
        $bac->forceFill(['must_change_password' => false])->save();
        $this->actingAs($bac)->post(route('bac-secretariat.resolutions.store'), [
            'save_action' => 'draft', 'title' => 'A resolution for office supplies', 'resolution_number' => 'TYPED',
        ])->assertSessionHasNoErrors();

        $resolution = BacResolution::where('prepared_by_user_id', $bac->id)->firstOrFail();
        $this->assertNull($resolution->resolution_number);
        $this->assertSame('Rod Ivan Cuares Pano', $resolution->approval_signatory['name']);
        $this->assertStringStartsWith('PT-BAC-', $resolution->document_reference_number);
        $this->get(route('bac-secretariat.resolutions.print', $resolution))->assertOk()
            ->assertDontSeeText('BAC RESOLUTION NO.')->assertDontSeeText('TYPED')->assertSeeText('Rod Ivan Cuares Pano');
        $resolution->update(['resolution_number' => '237']);
        $this->get(route('bac-secretariat.resolutions.print', $resolution))->assertOk()->assertSeeText('NO. 237');
    }

    public function test_standalone_po_uses_its_fund_and_continues_across_months(): void
    {
        $staff = User::where('user_id', User::PROCUREMENT_CONTROLLER_USER_ID)->firstOrFail();
        $this->actingAs($staff);
        $defaults = ['prepared_by_user_id' => $staff->id, 'fiscal_year' => 2026, 'status' => PurchaseOrder::STATUS_PENDING_CONTROL];
        PurchaseOrder::create([...$defaults, 'po_number' => '401-2026-02-018']);
        $order = PurchaseOrder::create($defaults);
        $this->patch(route('pr-numbering.purchase-orders.assign', $order), ['po_date' => '2026-12-19'])
            ->assertSessionHasErrors('official_fund_code');
        $this->assertNull($order->fresh()->po_number);
        $this->getJson(route('pr-numbering.purchase-orders.number-preview', [$order, 'po_date' => '2026-12-19', 'official_fund_code' => '401']))
            ->assertJsonPath('number', '401-2026-12-019');
        $this->patch(route('pr-numbering.purchase-orders.assign', $order), ['po_date' => '2026-12-19', 'official_fund_code' => '401'])
            ->assertSessionHasNoErrors();
        $this->assertSame('401-2026-12-019', $order->fresh()->po_number);
        $next = PurchaseOrder::create($defaults);
        $this->patch(route('pr-numbering.purchase-orders.assign', $next), ['po_date' => '2026-12-20', 'official_fund_code' => '221'])
            ->assertSessionHasNoErrors();
        $this->assertSame('221-2026-12-001', $next->fresh()->po_number);
    }

    public function test_head_office_can_submit_an_incomplete_po_for_control_assignment(): void
    {
        $originator = User::where('user_id', 'MCR-001')->firstOrFail();

        $purchaseOrder = PurchaseOrder::create([
            'fiscal_year' => 2026,
            'status' => PurchaseOrder::STATUS_DRAFT,
            'prepared_by_user_id' => $originator->id,
        ]);

        $this->actingAs($originator)
            ->patch(route('head-office.purchase-orders.update', $purchaseOrder), [
                'save_action' => 'submit',
            ])
            ->assertRedirect(route('head-office.purchase-orders.show', $purchaseOrder));

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => PurchaseOrder::STATUS_PENDING_CONTROL,
            'submitted_by_user_id' => $originator->id,
        ]);
    }
}
