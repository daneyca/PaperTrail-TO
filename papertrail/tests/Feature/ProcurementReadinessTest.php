<?php

namespace Tests\Feature;

use App\Models\BacResolution;
use App\Models\ElectronicSignature;
use App\Models\InspectionAcceptanceRecord;
use App\Models\Office;
use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\Role;
use App\Models\SignatureRequest;
use App\Models\User;
use App\Services\InspectionSignatureWorkflowService;
use App\Services\ProcurementReadinessService;
use App\Services\RfqSupplierWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProcurementReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_rfq_displays_missing_signature_and_blocks_a_direct_invitation_then_accepts_a_signed_rfq(): void
    {
        [$owner, $rfq] = $this->rfq();
        $this->actingAs($owner)->get(route('head-office.rfqs.show', $rfq))->assertOk()
            ->assertSee('Requirements before proceeding')->assertSee('Before creating supplier links')
            ->assertSee('2 of 3 complete')->assertSee('Needs attention');
        $this->post(route('head-office.rfqs.quotations.invite', $rfq), $this->invitation())
            ->assertSessionHasErrors('supplier_name');
        $this->assertDatabaseCount('rfq_supplier_quotations', 0);

        $this->signRfq($rfq);
        $this->get(route('head-office.rfqs.show', $rfq))->assertOk()->assertSee('3 of 3 complete');
        $this->post(route('head-office.rfqs.quotations.invite', $rfq), $this->invitation())
            ->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertDatabaseCount('rfq_supplier_quotations', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Supplier Invited', 'user_id' => $owner->id]);
    }

    public function test_missing_rfq_control_or_items_cannot_be_bypassed_by_posting_directly(): void
    {
        [$owner, $rfq] = $this->rfq();
        $rfq->update(['control_assigned_at' => null]);
        $this->signRfq($rfq);
        $this->actingAs($owner)->post(route('head-office.rfqs.quotations.invite', $rfq), $this->invitation())
            ->assertSessionHasErrors('supplier_name');
        $this->assertFalse(app(ProcurementReadinessService::class)->rfqInvitation($rfq)['control']['complete']);

        $rfq->update(['control_assigned_at' => now()]);
        $rfq->items()->delete();
        $this->signRfq($rfq);
        $this->post(route('head-office.rfqs.quotations.invite', $rfq), $this->invitation())
            ->assertSessionHasErrors('supplier_name');
        $this->assertFalse(app(ProcurementReadinessService::class)->rfqInvitation($rfq)['items']['complete']);
        $this->assertDatabaseCount('rfq_supplier_quotations', 0);
    }

    public function test_another_staff_member_cannot_use_the_rfq_invitation_action(): void
    {
        [$owner, $rfq] = $this->rfq();
        $this->signRfq($rfq);
        $other = User::factory()->create(['user_id' => 'READINESS-OTHER', 'role' => User::ROLE_OFFICE_PREPARER,
            'role_id' => Role::where('code', 'office_preparer')->value('id'), 'office_id' => $owner->office_id, 'status' => User::STATUS_ACTIVE,
            'must_change_password' => false]);
        $this->actingAs($other)->post(route('head-office.rfqs.quotations.invite', $rfq), $this->invitation())
            ->assertForbidden();
        $this->assertDatabaseCount('rfq_supplier_quotations', 0);
    }

    public function test_po_explains_missing_control_and_inactive_signer_and_does_not_route(): void
    {
        [$owner, $order] = $this->order();
        $order->update(['po_number' => null, 'po_date' => null, 'status' => PurchaseOrder::STATUS_SUBMITTED]);
        User::where('user_id', 'ACC-001')->update(['status' => User::STATUS_INACTIVE]);
        $checks = app(ProcurementReadinessService::class)->purchaseOrderRouting($order);
        $this->assertFalse($checks['number']['complete']);
        $this->assertFalse($checks['ACC-001']['complete']);
        $this->actingAs($owner)->get(route('head-office.purchase-orders.show', $order))->assertOk()
            ->assertSee('Requirements before proceeding')->assertSee('Official PO number and date')
            ->assertSee('Municipal Accountant account available');
        $this->patch(route('head-office.purchase-orders.submit-for-signatures', $order))->assertSessionHas('error');
        $this->assertDatabaseCount('signature_requests', 0);
        $this->assertDatabaseCount('supplier_signature_requests', 0);
        $this->assertSame(PurchaseOrder::STATUS_SUBMITTED, $order->fresh()->status);
    }

    public function test_ready_po_routes_once_and_displays_internal_signatures_separately_from_supplier_acceptance(): void
    {
        [$owner, $order] = $this->order();
        $order->update(['status' => PurchaseOrder::STATUS_SUBMITTED]);
        $this->actingAs($owner)->patch(route('head-office.purchase-orders.submit-for-signatures', $order))
            ->assertSessionMissing('error')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('signature_requests', 2);
        $this->assertDatabaseCount('supplier_signature_requests', 1);
        $this->get(route('head-office.purchase-orders.show', $order))->assertOk()
            ->assertSee('For internal PO approval')->assertSee('0 of 2 complete')
            ->assertSee('Supplier acceptance (Conforme) is recorded separately');
        $this->patch(route('head-office.purchase-orders.submit-for-signatures', $order))->assertSessionHas('error');
        $this->assertDatabaseCount('signature_requests', 2);
        $this->assertDatabaseCount('supplier_signature_requests', 1);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Purchase Order Submitted for Signatures', 'user_id' => $owner->id]);
    }

    public function test_inspection_explains_missing_date_and_blocks_routing_until_the_date_is_saved(): void
    {
        [$owner, $order] = $this->order();
        $record = InspectionAcceptanceRecord::create(['purchase_order_id' => $order->id,
            'status' => InspectionAcceptanceRecord::STATUS_INSPECTED, 'inspection_date' => '2026-12-15']);
        $this->actingAs($owner)->get(route('head-office.inspection.show', $order))->assertOk()
            ->assertSee('Requirements before proceeding')->assertSee('Date received recorded')
            ->assertSee('Enter the date received before requesting signatures.');
        $this->patch(route('head-office.inspection.submit-for-signatures', $order))->assertSessionHasErrors('signatures');
        $this->assertDatabaseCount('signature_requests', 0);
        $record->update(['acceptance_date' => '2026-12-15']);
        $this->patch(route('head-office.inspection.submit-for-signatures', $order))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('signature_requests', 3);
    }

    public function test_signing_status_alone_cannot_replace_three_actual_inspection_signatures(): void
    {
        [$owner, $order] = $this->order();
        $record = InspectionAcceptanceRecord::create(['purchase_order_id' => $order->id,
            'status' => InspectionAcceptanceRecord::STATUS_INSPECTED,
            'inspection_date' => '2026-12-15', 'acceptance_date' => '2026-12-15']);
        app(InspectionSignatureWorkflowService::class)->submit($record, $owner);
        SignatureRequest::query()->update(['status' => SignatureRequest::STATUS_SIGNED, 'signed_at' => now()]);
        $this->assertFalse(app(InspectionSignatureWorkflowService::class)->isFullySigned($record->refresh()));
        $this->actingAs($owner)->get(route('head-office.inspection.show', $order))->assertOk()
            ->assertSee('Before acceptance or completion')->assertSee('Needs attention')->assertDontSee('Mark Accepted');
        $this->patch(route('head-office.inspection.accept', $order), ['acceptance_date' => '2026-12-15'])->assertSessionHas('error');
        $this->patch(route('head-office.inspection.complete', $order))->assertSessionHas('error');
        $this->assertSame(PurchaseOrder::STATUS_ISSUED, $order->fresh()->status);
    }

    public function test_bac_secretariat_views_also_show_the_requirements_panel(): void
    {
        [, $rfq] = $this->rfq();
        [, $order] = $this->order();
        $secretariat = User::where('user_id', 'BACSEC-003')->firstOrFail();
        $secretariat->update(['must_change_password' => false]);
        $this->actingAs($secretariat)->get(route('bac-secretariat.rfqs.show', $rfq))
            ->assertOk()->assertSee('Requirements before proceeding');
        $this->get(route('bac-secretariat.purchase-orders.show', $order))
            ->assertOk()->assertSee('Requirements before proceeding');
    }

    private function owner(): User
    {
        $office = Office::firstOrCreate(['code' => 'READINESS'], ['name' => 'Readiness Test Office',
            'type' => Office::TYPE_END_USER, 'is_requesting_office' => true, 'status' => Office::STATUS_ACTIVE]);

        return User::firstOrCreate(['user_id' => 'READINESS-OWNER'], ['name' => 'Readiness Owner',
            'email' => 'readiness@example.test', 'password' => bcrypt('password'), 'office_id' => $office->id,
            'role' => User::ROLE_HEAD_OFFICE, 'status' => User::STATUS_ACTIVE, 'must_change_password' => false]);
    }

    private function rfq(): array
    {
        $owner = $this->owner();
        $pr = ProcurementDocument::create(['document_type' => 'PR', 'title' => 'Readiness test supplies',
            'fiscal_year' => 2026, 'status' => ProcurementDocument::STATUS_READY_FOR_RFQ,
            'submitting_office_id' => $owner->office_id, 'current_office_id' => $owner->office_id,
            'prepared_by_user_id' => $owner->id, 'submitted_by_user_id' => $owner->id]);
        $resolution = BacResolution::create(['source_pr_document_id' => $pr->id, 'fiscal_year' => 2026,
            'resolution_number' => 'READINESS-RES', 'status' => BacResolution::STATUS_RETURNED_TO_END_USER,
            'prepared_by_user_id' => $owner->id]);
        $officer = User::where('user_id', User::PROCUREMENT_CONTROLLER_USER_ID)->firstOrFail();
        $rfq = Rfq::create(['source_pr_document_id' => $pr->id, 'source_bac_resolution_id' => $resolution->id,
            'rfq_number' => 'READINESS-RFQ', 'rfq_date' => '2026-12-15', 'status' => Rfq::STATUS_SUBMITTED,
            'prepared_by_user_id' => $owner->id, 'submitted_by_user_id' => $owner->id,
            'procurement_officer_user_id' => $officer->id, 'procurement_officer_name' => $officer->name,
            'supplier_response_enabled' => true, 'control_assigned_by_user_id' => $officer->id,
            'control_assigned_at' => now(), 'purpose' => 'Test supplies']);
        $rfq->items()->create(['item_no' => 1, 'description' => 'Bond paper', 'quantity' => 2, 'unit_of_issue' => 'Reams']);

        return [$owner, $rfq];
    }

    private function signRfq(Rfq $rfq): void
    {
        ElectronicSignature::create(['signature_uuid' => (string) Str::uuid(), 'document_type' => 'rfq',
            'document_id' => $rfq->id, 'signatory_slot' => 'procurement_officer',
            'signer_user_id' => $rfq->procurement_officer_user_id, 'signer_name' => $rfq->procurement_officer_name,
            'signature_status' => ElectronicSignature::STATUS_SIGNED, 'signed_at' => now(),
            'document_hash_before' => app(RfqSupplierWorkflowService::class)->documentHash($rfq)]);
    }

    private function order(): array
    {
        $owner = $this->owner();
        foreach (['MO-001', 'ACC-001', 'MO-STAFF', 'MCR-001', 'PC-001'] as $code) {
            $signerOffice = Office::firstOrCreate(['code' => 'READINESS-'.$code], [
                'name' => $code.' Signatory Office', 'type' => Office::TYPE_END_USER,
                'is_requesting_office' => true, 'status' => Office::STATUS_ACTIVE,
            ]);
            $user = User::firstOrCreate(['user_id' => $code], [
                'name' => $code.' Test Signer', 'email' => strtolower($code).'@readiness.example.test',
                'password' => bcrypt('password'), 'office_id' => $signerOffice->id,
                'role' => $code === 'MO-STAFF' ? User::ROLE_OFFICE_PREPARER : User::ROLE_HEAD_OFFICE,
                'status' => User::STATUS_ACTIVE, 'must_change_password' => false,
            ]);
            $user->update(['status' => User::STATUS_ACTIVE]);
        }
        $order = PurchaseOrder::create(['po_number' => 'READINESS-PO', 'po_date' => '2026-12-15',
            'supplier_name' => 'Sample Supplier', 'fiscal_year' => 2026, 'prepared_by_user_id' => $owner->id,
            'status' => PurchaseOrder::STATUS_ISSUED]);
        $order->items()->create(['item_no' => 1, 'description' => 'Bond paper', 'item_description' => 'Bond paper',
            'quantity' => 2, 'unit' => 'Reams', 'unit_cost' => 100, 'total_cost' => 200]);

        return [$owner, $order];
    }

    private function invitation(): array
    {
        return ['supplier_name' => 'Sample Supplier', 'expires_on' => now('Asia/Manila')->addDay()->toDateString()];
    }
}
