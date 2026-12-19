<?php

namespace Tests\Feature;

use App\Models\AccountingReview;
use App\Models\BudgetReview;
use App\Models\ProcurementDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BudgetObligationTest extends TestCase
{
    use RefreshDatabase;

    private User $budgetOfficer;
    private User $accountant;
    private ProcurementDocument $document;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed();
        $this->budgetOfficer = User::where('user_id', 'MBO-001')->firstOrFail();
        $this->accountant = User::where('user_id', 'ACC-001')->firstOrFail();
        $this->document = ProcurementDocument::create([
            'tracking_number' => 'TEST-BUDGET-OBLIGATION',
            'document_type' => 'PR',
            'title' => 'Funding review test',
            'fiscal_year' => 2026,
            'fund_cluster' => '101',
            'total_amount' => '500.00',
            'current_office_id' => $this->budgetOfficer->office_id,
            'assigned_to_user_id' => $this->budgetOfficer->id,
            'status' => ProcurementDocument::STATUS_PENDING_BUDGET_REVIEW,
            'stage' => ProcurementDocument::STAGE_BUDGET_REVIEW,
        ]);
    }

    private function startBudgetReview(): string
    {
        $this->actingAs($this->budgetOfficer)->patch(route('budget.pending-review.start', $this->document));

        return $this->get(route('budget.pending-review.show', $this->document))->assertOk()
            ->assertSee('Approve funding and send to Accounting')->viewData('reviewVersion');
    }

    private function approveBudget(string $version): BudgetReview
    {
        $this->actingAs($this->budgetOfficer)->patch(route('budget.pending-review.mark-available', $this->document), [
            'review_version' => $version, 'fund_source' => 'General Fund', 'available_amount' => '1000.00',
        ])->assertRedirect(route('budget.pending-review.index'))->assertSessionHasNoErrors();
        $this->assertSame(ProcurementDocument::STATUS_PENDING_ACCOUNTING_REVIEW, $this->document->refresh()->status);
        return $this->document->budgetReviews()->where('review_status', BudgetReview::STATUS_BUDGET_AVAILABLE)->latest('id')->firstOrFail();
    }

    private function startAccountingReview(): void
    {
        $this->actingAs($this->accountant)->patch(route('accounting.pending-review.start', $this->document));
        $this->assertSame(ProcurementDocument::STATUS_UNDER_ACCOUNTING_REVIEW, $this->document->refresh()->status);
    }

    private function finalize(?int $budgetReviewId): \Illuminate\Testing\TestResponse
    {
        return $this->patch(route('accounting.pending-review.verify', $this->document), [
            'budget_review_id' => $budgetReviewId,
            'account_code' => 'TEST-01',
            'responsibility_center' => 'Test office',
        ]);
    }

    public function test_two_officers_finalize_and_forward_once_with_a_reviewable_record(): void
    {
        $version = $this->startBudgetReview();
        $this->patch(route('budget.pending-review.mark-available', $this->document), [
            'review_version' => $version, 'fund_source' => 'General Fund', 'available_amount' => '499.99',
        ])->assertSessionHasErrors('available_amount');
        $budget = $this->approveBudget($version);
        $this->assertSame($this->budgetOfficer->id, $budget->approved_by_login_id);
        $this->assertFalse($this->document->accountingReviews()->whereNotNull('budget_review_id')->exists());

        $this->actingAs($this->accountant);
        $this->finalize($budget->id)->assertSessionHas('error');
        $this->startAccountingReview();
        $this->get(route('accounting.pending-review.show', $this->document))->assertOk()
            ->assertSee('Approve and finalize budget obligation')->assertSee('500.00');
        $this->finalize($budget->id)->assertRedirect(route('accounting.pending-review.index'));
        $this->assertSame(ProcurementDocument::STATUS_PENDING_BAC_SECRETARIAT_REVIEW, $this->document->refresh()->status);
        $approval = $this->document->accountingReviews()->whereNotNull('budget_review_id')->sole();
        $this->assertSame($budget->id, $approval->budgetApproval->id);
        $this->assertSame($this->accountant->id, $approval->approved_by_login_id);
        $this->assertNotNull($approval->completed_at);
        $this->get(route('accounting.reviewed.show', $this->document))->assertOk()
            ->assertSee('Budget obligation finalized')->assertSee($this->budgetOfficer->name)->assertSee($this->accountant->name);
        $this->finalize($budget->id)->assertSessionHas('error');
        $this->assertSame(1, $this->document->accountingReviews()->whereNotNull('budget_review_id')->count());
        $this->assertSame(1, $this->document->routingHistories()->where('status_to', ProcurementDocument::STATUS_PENDING_BAC_SECRETARIAT_REVIEW)->count());
    }

    public function test_one_person_cannot_approve_twice_using_linked_roles(): void
    {
        $budget = $this->approveBudget($this->startBudgetReview());
        $this->accountant->forceFill(['principal_user_id' => $this->budgetOfficer->id])->save();
        $this->actingAs($this->budgetOfficer)->withSession(['active_workspace_id' => $this->accountant->id])
            ->patch(route('accounting.pending-review.start', $this->document));
        $this->get(route('accounting.pending-review.show', $this->document))->assertOk()
            ->assertSee('A different Accounting Officer must approve')->assertDontSee('Approve and finalize budget obligation');
        $this->finalize($budget->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'One person cannot give both approvals'));
        $this->assertSame(ProcurementDocument::STATUS_UNDER_ACCOUNTING_REVIEW, $this->document->refresh()->status);
        $this->assertDatabaseMissing('accounting_reviews', ['budget_review_id' => $budget->id]);
    }

    public function test_an_accounting_queue_status_or_an_unrelated_officer_cannot_supply_budget_approval(): void
    {
        $this->document->update([
            'status' => ProcurementDocument::STATUS_PENDING_ACCOUNTING_REVIEW,
            'current_office_id' => $this->accountant->office_id, 'assigned_to_user_id' => $this->accountant->id,
            'budget_status' => BudgetReview::STATUS_BUDGET_AVAILABLE,
            'budget_reviewed_by_user_id' => $this->budgetOfficer->id, 'budget_reviewed_at' => now(),
        ]);
        $this->startAccountingReview();
        $this->finalize(null)->assertSessionHas('error', fn ($message) => str_contains($message, 'Return this document to Budget'));
        $this->actingAs(User::where('user_id', 'MCR-001')->firstOrFail());
        $this->finalize(null)->assertRedirect(route('dashboard'));
        $this->assertSame(ProcurementDocument::STATUS_UNDER_ACCOUNTING_REVIEW, $this->document->refresh()->status);
        $this->assertFalse($this->document->accountingReviews()->where('review_status', AccountingReview::STATUS_ACCOUNTING_VERIFIED)->exists());
    }

    public function test_changing_a_workspace_link_cannot_erase_who_gave_the_first_approval(): void
    {
        $this->budgetOfficer->forceFill(['principal_user_id' => $this->accountant->id])->save();
        $this->actingAs($this->accountant)->withSession(['active_workspace_id' => $this->budgetOfficer->id])
            ->patch(route('budget.pending-review.start', $this->document));
        $version = $this->get(route('budget.pending-review.show', $this->document))->assertOk()->viewData('reviewVersion');
        $this->patch(route('budget.pending-review.mark-available', $this->document), [
            'review_version' => $version, 'fund_source' => 'General Fund', 'available_amount' => '500.00',
        ])->assertRedirect(route('budget.pending-review.index'));
        $approval = $this->document->budgetReviews()->whereNotNull('approved_by_login_id')->sole();
        $this->assertSame($this->accountant->id, $approval->approved_by_login_id);

        $this->budgetOfficer->forceFill(['principal_user_id' => null])->save();
        $this->withSession(['active_workspace_id' => $this->accountant->id]);
        $this->startAccountingReview();
        $this->finalize($approval->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'One person cannot give both approvals'));
        $this->assertDatabaseMissing('accounting_reviews', ['budget_review_id' => $approval->id]);
    }

    public function test_changed_amount_and_funding_require_new_approvals_and_stale_forms_are_rejected(): void
    {
        $oldVersion = $this->startBudgetReview();
        $first = $this->approveBudget($oldVersion);
        $this->startAccountingReview();
        $this->document->update(['fund_cluster' => '401']);
        $this->finalize($first->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'funding details'));
        $this->document->update(['fund_cluster' => '101', 'total_amount' => '600.00']);
        $this->finalize($first->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'current amount'));
        $this->patch(route('accounting.pending-review.return', $this->document), [
            'return_target' => 'budget', 'comments' => 'Please review the revised amount.',
        ])->assertRedirect(route('accounting.pending-review.index'));
        $this->actingAs($this->budgetOfficer)->get(route('budget.pending-review.index'))->assertOk()->assertSee($this->document->tracking_number);
        $this->get(route('budget.pending-review.show', $this->document))->assertOk()->assertSee('Start Review');
        $version = $this->startBudgetReview();
        $this->patch(route('budget.pending-review.mark-available', $this->document), [
            'review_version' => $oldVersion, 'fund_source' => 'General Fund', 'available_amount' => '1000.00',
        ])->assertSessionHas('error', fn ($message) => str_contains($message, 'review has changed'));
        $second = $this->approveBudget($version);
        $this->startAccountingReview();
        $this->finalize($first->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'approval has changed'));
        $this->finalize($second->id)->assertRedirect(route('accounting.pending-review.index'));
        $this->assertFalse($this->document->accountingReviews()->where('budget_review_id', $first->id)->exists());
        $this->assertSame('600.00', $this->document->accountingReviews()->whereNotNull('budget_review_id')->sole()->budgetApproval->requested_amount);
    }

    public function test_an_existing_completed_budget_review_can_support_a_new_accounting_decision(): void
    {
        $this->document->update([
            'status' => ProcurementDocument::STATUS_PENDING_ACCOUNTING_REVIEW,
            'current_office_id' => $this->accountant->office_id, 'assigned_to_user_id' => $this->accountant->id,
            'budget_status' => BudgetReview::STATUS_BUDGET_AVAILABLE,
            'budget_reviewed_by_user_id' => $this->budgetOfficer->id, 'budget_reviewed_at' => now(),
        ]);
        $budget = $this->document->budgetReviews()->create([
            'review_status' => BudgetReview::STATUS_BUDGET_AVAILABLE, 'reviewed_by_user_id' => $this->budgetOfficer->id,
            'requested_amount' => '500.00', 'available_amount' => '600.00', 'fund_source' => 'General Fund', 'completed_at' => now(),
        ]);
        $this->startAccountingReview();
        $this->document->update(['fund_cluster' => '401']);
        $this->finalize($budget->id)->assertSessionHas('error', fn ($message) => str_contains($message, 'earlier Budget approval'));
        $this->document->update(['fund_cluster' => '101']);
        $this->finalize($budget->id)->assertRedirect(route('accounting.pending-review.index'));
        $this->assertDatabaseHas('accounting_reviews', ['budget_review_id' => $budget->id, 'approved_by_login_id' => $this->accountant->id]);
    }

    public function test_old_accounting_records_are_viewable_without_claiming_two_verified_approvals(): void
    {
        $this->document->update([
            'status' => ProcurementDocument::STATUS_PENDING_BAC_SECRETARIAT_REVIEW,
            'accounting_status' => AccountingReview::STATUS_ACCOUNTING_VERIFIED,
            'accounting_reviewed_by_user_id' => $this->accountant->id,
            'accounting_reviewed_at' => now(),
        ]);
        $this->document->accountingReviews()->create([
            'review_status' => AccountingReview::STATUS_ACCOUNTING_VERIFIED,
            'reviewed_by_user_id' => $this->accountant->id, 'completed_at' => now(),
        ]);
        $this->actingAs($this->accountant)->get(route('accounting.reviewed.show', $this->document))
            ->assertOk()->assertSee($this->accountant->name)->assertDontSee('Budget obligation finalized');
    }
}
