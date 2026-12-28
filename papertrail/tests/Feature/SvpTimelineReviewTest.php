<?php

namespace Tests\Feature;

use App\Models\{AbstractQuotation, DocumentAttachment, PhilgepsPosting, Rfq};
use Illuminate\Support\Facades\{DB, Schema, Storage};
use App\Services\SvpTimelineReview;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SvpTimelineReviewTest extends TestCase
{
    public function test_linked_posting_and_proof(): void
    {
        config(['database.connections.review' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('review');
        Storage::fake('local');
        foreach ([new PhilgepsPosting(), new DocumentAttachment()] as $model) {
            Schema::create($model->getTable(), function ($table) use ($model) {
                $table->id();
                foreach (array_unique([...$model->getFillable(), 'created_at', 'updated_at', 'deleted_at']) as $name) {
                    if ($name !== 'id') {
                        $table->text($name)->nullable();
                    }
                }
            });
        }
        $rfq = new Rfq(['abc_amount' => 210000]);
        $rfq->id = 123;
        $rfq->exists = true;
        $notice = PhilgepsPosting::create(['related_document_type' => Rfq::class, 'related_document_id' => 123,
            'status' => 'posted', 'philgeps_reference_number' => 'PILOT', 'posting_date' => '2025-06-01',
            'closing_at' => '2025-06-04 04:00:00']);
        $notice->attachments()->create(['status' => DocumentAttachment::STATUS_ACTIVE, 'disk' => 'local',
            'file_path' => 'pilot.txt', 'file_hash' => hash('sha256', 'sample')]);
        Storage::disk('local')->put('pilot.txt', 'sample');
        $valid = ['law' => '12009', 'deadline' => '2025-06-04T12:00', 'invited' => 3, 'received' => 1,
            'evidence' => 'PILOT REGISTER', 'channels' => 1];
        $service = new SvpTimelineReview();
        $this->assertEquals($notice->id, $service->review($rfq, $valid, true, '2025-06-05')['posting_id']);
        $html = view('partials.svp-quotation-review', ['sourceRfq' => $rfq, 'abstract' => new AbstractQuotation(),
            'errors' => new \Illuminate\Support\ViewErrorBag()])->render();
        $this->assertStringContainsString('2025-06-04T12:00', $html);
        foreach ([['channels' => 0], ['deadline' => '2025-06-04T11:59'], []] as $change) {
            if (!$change) {
                Storage::disk('local')->put('pilot.txt', 'changed');
            }
            try {
                $service->review($rfq, $change + $valid, true, '2025-06-05');
                $this->fail('Incomplete evidence accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('svp_review', $e->errors());
            }
        }
    }

    public function test_notice_boundaries(): void
    {
        $service = new SvpTimelineReview();
        foreach ([
            [50000, '2025-02-24', '2025-02-25', true],
            [50000.01, '2025-02-24', '2025-02-25', false],
            [200000, '2025-02-25', '2025-02-26', true],
            [200000.01, '2025-02-25', '2025-02-26', false],
            [200000.01, '2025-02-25', '2025-02-27', true],
            [50000, '2099-01-01', '2099-01-03', false],
        ] as [$amount, $first, $last, $allowed]) {
            try {
                $service->checkNotice(new Rfq(['abc_amount' => $amount]), $first, $last.'T10:00');
                $this->assertTrue($allowed);
            } catch (ValidationException $e) {
                $this->assertFalse($allowed);
            }
        }
    }

    public function test_drafts_and_submission_rules(): void
    {
        $service = new SvpTimelineReview();
        $rfq = new Rfq(['abc_amount' => 200000]);
        $valid = ['law' => '12009', 'deadline' => '2025-06-02T11:00', 'invited' => 3,
            'received' => 1, 'evidence' => 'PILOT REGISTER'];
        $this->assertSame([], $service->review($rfq, [], false, null));
        $this->assertNull($service->review(null, [], true, null));
        $this->assertSame(1, $service->review($rfq, $valid, true, '2025-06-02')['received']);
        foreach ([
            ['invited' => 2], ['received' => 0], ['deadline' => '2099-01-01T12:00'],
            ['published' => '2025-01-01'], ['law' => '9184'], ['evidence' => ''],
        ] as $change) {
            try {
                $service->review($rfq, $change + $valid, true, '2025-06-02');
                $this->fail('Invalid submission accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('svp_review', $e->errors());
            }
        }
    }
}
