<?php

namespace App\Services;

use App\Models\AccountingReview;
use App\Models\BudgetReview;
use App\Models\ProcurementDocument;
use App\Models\User;

class BudgetObligationService
{
    public function fundingDetails(ProcurementDocument $document): array
    {
        return $document->only(['fiscal_year', 'submitting_office_id', 'fund_cluster', 'fund_source', 'app_item_id']);
    }

    public function reviewVersion(ProcurementDocument $document, ?BudgetReview $latestReview): string
    {
        return hash('sha256', json_encode([
            $latestReview?->id, $document->total_amount, $this->fundingDetails($document),
        ], JSON_THROW_ON_ERROR));
    }

    public function approvalIssue(ProcurementDocument $document, ?BudgetReview $budget, User $accountant): ?string
    {
        if ($document->budget_status !== BudgetReview::STATUS_BUDGET_AVAILABLE || ! $document->budget_reviewed_at
            || ! $budget || $budget->review_status !== BudgetReview::STATUS_BUDGET_AVAILABLE
            || ! $budget->completed_at || ! $budget->reviewedBy || blank($budget->fund_source)
            || (int) $budget->reviewed_by_user_id !== (int) $document->budget_reviewed_by_user_id) {
            return 'Return this document to Budget for approval before finalizing the obligation.';
        }

        if ($budget->requested_amount !== $document->total_amount || $budget->available_amount === null
            || $budget->available_amount < $document->total_amount
            || ($budget->approved_funding_details !== null && $budget->approved_funding_details != $this->fundingDetails($document))) {
            return 'The Budget approval does not cover the current amount or funding details. Return the document to Budget for a new approval.';
        }

        // Older reviews recorded the workspace but did not record the approving person's login.
        $budgetOfficer = $budget->reviewedBy;
        if ($budget->approved_by_login_id === null) {
            $funds = app(OfficialPrNumberService::class);
            $approvedFund = $funds->fundCodeForSource($budget->fund_source);
            $currentFund = $funds->fundCode($document);
            if ($budget->approved_funding_details !== null || ! $budgetOfficer->hasRole(User::ROLE_BUDGET)
                || ($approvedFund && $currentFund && $approvedFund !== $currentFund)
                || $document->accountingReviews()->where('completed_at', '>=', $budget->completed_at)->exists()) {
                return 'The earlier Budget approval cannot be confirmed for this review. Return the document to Budget for a new approval.';
            }
        }

        $budgetLogin = $budgetOfficer->principal_user_id ?? $budgetOfficer->id;
        $accountingLogin = $accountant->principal_user_id ?? $accountant->id;
        if ((int) $budgetLogin === (int) $accountingLogin || (int) $budget->approved_by_login_id === (int) $accountingLogin
            || (int) $budget->reviewed_by_user_id === (int) $accountant->id) {
            return 'A different Accounting Officer must approve this obligation. One person cannot give both approvals.';
        }

        if (AccountingReview::where('budget_review_id', $budget->id)->exists()) {
            return 'This Budget approval already finalized an obligation. Return the document to Budget for a new approval.';
        }

        return null;
    }
}
