<?php

namespace Tests\Feature;

use App\Http\Controllers\BacSecretariat\SvpPostingController;
use App\Models\{AuditLog, DocumentAttachment, DocumentRoutingHistory, ProcurementDocument, SvpChainEvent, SvpPostingRecord, SvpProcurementChain, User};
use App\Services\{ProcurementReadinessService, SvpChainService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SvpTransitionEvidenceTest extends TestCase
{
    private SvpProcurementChain $chain;
    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Requires pdo_sqlite for isolated fixtures.');
        }
        config(['database.connections.evidence' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('evidence');
        Storage::fake('local');
        foreach ([new ProcurementDocument, new SvpProcurementChain, new SvpChainEvent, new SvpPostingRecord,
            new DocumentAttachment, new DocumentRoutingHistory, new AuditLog] as $model) {
            Schema::connection('evidence')->create($model->getTable(), function (Blueprint $table) use ($model) {
                $table->id();
                foreach (array_unique([...$model->getFillable(), 'created_at', 'updated_at', 'deleted_at']) as $key) {
                    if (in_array($key, ['total_amount', 'approved_budget'], true)) {
                        $table->decimal($key, 14, 2)->nullable();
                    } elseif ($key !== 'id') {
                        $table->text($key)->nullable();
                    }
                }
            });
        }
        DB::table('procurement_documents')->insert(['id' => 1, 'pr_no' => 'TEST', 'pr_date' => '2025-05-01',
            'total_amount' => '75000', 'status' => ProcurementDocument::STATUS_SVP_POSTING_REQUIRED]);
        $this->chain = SvpProcurementChain::create(['source_pr_document_id' => 1, 'total_amount' => '75000',
            'current_stage' => 'Posting', 'current_status' => ProcurementDocument::STATUS_SVP_POSTING_REQUIRED]);
        $this->actor = (new User)->forceFill(['id' => 3, 'user_id' => 'BACSEC-003']);
    }

    private function send(array $changes = [], bool $proof = false): void
    {
        $data = $changes + ['svp_procurement_chain_id' => 1, 'approved_budget' => 75000, 'posting_platform' => 'PhilGEPS',
            'philgeps_reference_number' => 'TEST-REF', 'posting_date' => '2025-05-01', 'closing_date' => '2025-05-05',
            'status' => 'pending_posting', 'action' => 'mark_posted'];
        $files = $proof ? ['posting_evidence' => UploadedFile::fake()->createWithContent('proof.pdf', "%PDF-1.4\nMock proof")] : [];
        $request = Request::create('/posting', 'POST', $data, [], $files);
        $request->setUserResolver(fn () => $this->actor);
        app(SvpPostingController::class)->store($request);
    }

    public function test_incomplete_posting_does_not_advance_from_either_entry_point(): void
    {
        $this->send(['action' => 'save', 'posting_date' => null, 'closing_date' => null]);
        $service = app(SvpChainService::class);
        $this->assertFalse($service->completePosting($this->chain, $this->actor)['ok']);
        foreach ([[], ['action' => 'save', 'status' => 'closed'], ['philgeps_reference_number' => null],
            ['posting_date' => '2099-01-01', 'closing_date' => '2099-01-04']] as $i => $changes) {
            try {
                $this->send($changes, $i >= 2);
                $this->fail('An incomplete transition was accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('posting_evidence', $e->errors());
            }
        }
        $this->assertSame('pending_posting', SvpPostingRecord::first()->status);
        $this->assertSame('Posting', $this->chain->fresh()->current_stage);
        $this->assertSame(ProcurementDocument::STATUS_SVP_POSTING_REQUIRED, ProcurementDocument::first()->status);
        $this->assertSame(0, DocumentRoutingHistory::count());
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertTrue(AuditLog::where('action', 'Posting Completion Denied')->exists());
    }

    public function test_valid_posting_advances_once_and_records_history(): void
    {
        $this->send([], true);
        $this->assertSame('RFQ', $this->chain->fresh()->current_stage);
        $this->assertSame(ProcurementDocument::STATUS_READY_FOR_RFQ, ProcurementDocument::first()->status);
        $this->assertFalse(app(SvpChainService::class)->completePosting($this->chain, $this->actor)['ok']);
        $this->assertSame(1, DocumentRoutingHistory::count());
        $this->assertTrue(AuditLog::where('action', 'SVP Posting Completed')->exists());
        $review = app(ProcurementReadinessService::class);
        $this->assertSame([], $review->missingMessages($review->svpReview($this->chain->fresh())));
    }

    public function test_comparison_uses_separate_thresholds_and_flags_uncertain_or_short_periods(): void
    {
        $review = app(ProcurementReadinessService::class);
        $this->chain->procurement_mode = 'SVP';
        foreach (['50000.00' => [false, false], '50000.01' => [true, false],
            '200000.00' => [true, false], '200000.01' => [true, true]] as $amount => $expected) {
            $this->chain->sourcePrDocument->total_amount = $amount;
            $this->chain->total_amount = $amount;
            $actual = array_map(fn ($message) => str_starts_with($message, 'Posting required'), $review->svpPostingComparison($this->chain));
            $this->assertSame($expected, array_values($actual));
        }
        $this->chain->setRelation('latestPostingRecord', new SvpPostingRecord(['posting_date' => '2025-04-01', 'closing_date' => '2025-04-02']));
        $this->assertStringContainsString('fewer than three', array_values($review->svpPostingComparison($this->chain))[1]);
        $this->chain->procurement_mode = 'Other';
        $this->assertArrayHasKey('Review required', $review->svpPostingComparison($this->chain));
    }

    public function test_stale_task_cannot_overwrite_a_returned_pr(): void
    {
        $this->send(['action' => 'save'], true);
        DB::table('procurement_documents')->update(['status' => ProcurementDocument::STATUS_RETURNED_BY_BUDGET]);
        $this->assertFalse(app(SvpChainService::class)->completePosting($this->chain, $this->actor)['ok']);
        $this->assertSame(ProcurementDocument::STATUS_RETURNED_BY_BUDGET, ProcurementDocument::first()->status);
        $this->assertSame(0, DocumentRoutingHistory::count());
    }

    public function test_chain_review_flags_unrelated_records_and_accepts_matching_links(): void
    {
        $review = app(ProcurementReadinessService::class);
        $this->chain->forceFill(['rfq_id' => 2, 'abstract_id' => 3, 'purchase_order_id' => 4, 'inspection_id' => 5]);
        $this->chain->setRelation('rfq', new \App\Models\Rfq(['source_pr_document_id' => 99]));
        $this->chain->setRelation('abstract', new \App\Models\AbstractQuotation(['source_rfq_id' => 99]));
        $this->chain->setRelation('purchaseOrder', new \App\Models\PurchaseOrder(['source_pr_document_id' => 1, 'source_abstract_id' => 99]));
        $this->chain->setRelation('inspection', new \App\Models\InspectionAcceptanceRecord(['purchase_order_id' => 99]));
        $before = $review->svpReview($this->chain);
        $this->chain->rfq->source_pr_document_id = 1;
        $this->chain->abstract->source_rfq_id = 2;
        $this->chain->purchaseOrder->source_abstract_id = 3;
        $this->chain->inspection->purchase_order_id = 4;
        $after = $review->svpReview($this->chain);
        foreach (['rfq', 'abstract', 'order', 'inspection'] as $step) {
            $this->assertFalse($before[$step]['complete']);
            $this->assertTrue($after[$step]['complete']);
        }
    }

    public function test_related_forms_compile_and_review_shows_findings(): void
    {
        foreach (['bac-secretariat/svp-posting/create', 'bac-secretariat/svp-posting/show', 'svp-tracking/show'] as $view) {
            $markup = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $compiled = app('blade.compiler')->compileString($markup);
            $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
        }
        $this->assertStringContainsString('Workflow evidence', $compiled);
    }

    public function test_missing_budget_approval_blocks_finalization(): void
    {
        $issue = app(\App\Services\BudgetObligationService::class)->approvalIssue($this->chain->sourcePrDocument, null, $this->actor);
        $this->assertStringContainsString('Return this document to Budget', $issue);
    }

    public function test_wrong_actor_or_changed_proof_cannot_release_draft(): void
    {
        $this->send(['action' => 'save'], true);
        $service = app(SvpChainService::class);
        $this->assertFalse($service->completePosting($this->chain, new User)['ok']);
        $file = DocumentAttachment::firstOrFail();
        Storage::disk('local')->put($file->file_path, 'changed');
        $this->assertFalse($service->completePosting($this->chain, $this->actor)['ok']);
        Storage::disk('local')->delete($file->file_path);
        $this->assertFalse($service->completePosting($this->chain, $this->actor)['ok']);
        $this->assertSame(0, DocumentRoutingHistory::count());
    }
}
