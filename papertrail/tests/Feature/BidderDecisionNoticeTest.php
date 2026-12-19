<?php

namespace Tests\Feature;

use App\Jobs\SendBidderDecisionNotice;
use App\Models\BidderDecisionNotice;
use App\Models\CompetitiveBiddingRecord;
use App\Models\CompetitiveBiddingSupplier;
use App\Models\User;
use App\Services\BidderDecisionNoticeService;
use App\Services\BidderNoticeDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BidderDecisionNoticeTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = 'bac-secretariat.competitive-bidding.supporting-documents.';
    private const SMS_URL = 'https://api.semaphore.co/api/v4/messages';

    private ArrayTransport $inbox;
    private CompetitiveBiddingRecord $record;
    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'queue.default' => 'sync',
            'papertrail.email_notifications_enabled' => true,
            'mail.default' => 'bidder_inbox',
            'mail.mailers.bidder_inbox.transport' => 'bidder_inbox',
            'services.semaphore.key' => 'fixture-only',
            'services.semaphore.sender_name' => null,
        ]);
        $inbox = $this->inbox = new ArrayTransport();
        Mail::extend('bidder_inbox', fn () => $inbox);
        Http::preventStrayRequests();
        $this->reviewer = User::where('user_id', 'BACSEC-001')->firstOrFail();
        $this->reviewer->update(['must_change_password' => false, 'status' => User::STATUS_ACTIVE]);
        $this->actingAs($this->reviewer);
        $this->record = CompetitiveBiddingRecord::create([
            'reference_number' => 'CB-NOTICE-008', 'project_title' => 'Sample supply project',
            'created_by_user_id' => $this->reviewer->id,
        ]);
    }

    public function test_final_decision_contacts_only_its_bidder_and_records_separate_acceptances(): void
    {
        Http::fake([self::SMS_URL => Http::response([['message_id' => 8, 'status' => 'Queued']])]);
        $bidder = $this->addBidder('First Test Supplier', ['email' => 'first@example.test', 'mobile_number' => '0917 000 0001']);
        $other = $this->addBidder('Second Test Supplier', ['email' => 'second@example.test', 'mobile_number' => '09170000002']);
        $this->save($bidder, 'qualified', ['decision_remarks' => 'Staff-only evaluation details'])->assertSessionHasNoErrors();
        $this->save($bidder, 'qualified', ['decision_remarks' => 'Edited internal note'])->assertSessionHasNoErrors();

        $email = $this->inbox->messages()->sole()->getOriginalMessage();
        $this->assertCount(1, $email->getTo());
        $this->assertSame('first@example.test', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('CB-NOTICE-008', $email->getTextBody());
        $this->assertStringContainsString('as qualified', $email->getTextBody());
        $this->assertStringNotContainsString('Staff-only', $email->getTextBody());
        $this->assertStringNotContainsString($other->supplier_name, $email->getTextBody());
        Http::assertSent(fn (Request $request) => $request->url() === self::SMS_URL
            && $request['number'] === '639170000001' && str_contains($request['message'], 'as qualified')
            && ! str_contains($request['message'], 'Staff-only'));
        Http::assertSentCount(1);
        $this->assertSame(0, $other->decisionNotices()->count());
        $this->assertSame(2, $bidder->decisionNotices()->where('status', 'accepted')->whereNotNull('accepted_at')->count());
        $this->assertDatabaseHas('bidder_decision_notices', ['supplier_id' => $bidder->id, 'channel' => 'sms', 'provider_reference' => '8']);
        $this->get(route(self::ROUTES.'show', $this->record))->assertOk()->assertSee('Accepted by service');
    }

    public function test_preliminary_and_award_statuses_do_not_issue_post_qualification_notices(): void
    {
        $bidder = $this->addBidder('Sample bidder', ['email' => 'pending@example.test']);
        foreach (['under_review', 'for_disqualification', 'awarded'] as $status) {
            $this->save($bidder, $status)->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('bidder_decision_notices', 0);
        $this->assertCount(0, $this->inbox->messages());
        Http::assertNothingSent();
    }

    public function test_queue_replay_and_a_replaced_decision_do_not_send_old_results(): void
    {
        Queue::fake();
        $bidder = $this->addBidder('Sample bidder', ['email' => 'decision@example.test']);
        $this->save($bidder, 'qualified')->assertSessionHasNoErrors();
        $this->save($bidder, 'disqualified')->assertSessionHasNoErrors();
        Queue::assertPushedOn('mail', SendBidderDecisionNotice::class);
        $jobs = Queue::pushed(SendBidderDecisionNotice::class);
        $this->assertCount(2, $jobs);
        foreach ($jobs as $job) {
            $job->handle(app(BidderNoticeDelivery::class));
            $job->handle(app(BidderNoticeDelivery::class));
        }
        $this->assertStringContainsString('as disqualified', $this->inbox->messages()->sole()->getOriginalMessage()->getTextBody());
        $this->assertDatabaseHas('bidder_decision_notices', ['decision' => 'qualified', 'channel' => 'email', 'status' => 'superseded']);
        $this->assertDatabaseHas('bidder_decision_notices', ['decision' => 'disqualified', 'channel' => 'email', 'status' => 'accepted']);
    }

    public function test_contacts_can_be_added_later_and_a_failed_sms_can_be_retried_without_resending_email(): void
    {
        config(['services.semaphore.key' => null]);
        $bidder = $this->addBidder('Bidder without contacts');
        $this->save($bidder, 'disqualified')->assertSessionHasNoErrors();
        $this->assertSame(2, $bidder->decisionNotices()->where('status', 'missing_contact')->count());
        $this->save($bidder, 'disqualified', ['email' => 'late@example.test', 'mobile_number' => '+63 917 000 0003'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bidder_decision_notices', ['channel' => 'sms', 'status' => 'unavailable']);
        Http::assertNothingSent();

        config(['services.semaphore.key' => 'fixture-only']);
        Http::fake([self::SMS_URL => Http::sequence()
            ->push([['message_id' => 20, 'status' => 'Failed']])
            ->push([['message_id' => 21, 'status' => 'Pending']])]);
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bidder_decision_notices', ['channel' => 'sms', 'status' => 'failed', 'accepted_at' => null]);
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bidder_decision_notices', ['channel' => 'sms', 'status' => 'accepted', 'provider_reference' => '21']);
        $this->assertCount(1, $this->inbox->messages());
        Http::assertSentCount(2);
    }

    public function test_unconfirmed_sms_is_visible_and_an_ordinary_save_does_not_repeat_it(): void
    {
        Http::fake([self::SMS_URL => Http::response([], 503)]);
        $bidder = $this->addBidder('Sample bidder', ['mobile_number' => '09170000007']);
        $this->save($bidder, 'qualified')->assertSessionHasNoErrors();
        $this->save($bidder, 'qualified')->assertSessionHasNoErrors();
        $this->get(route(self::ROUTES.'show', $this->record))->assertOk()->assertSee('Delivery unconfirmed');
        Http::assertSentCount(1);
        $this->assertDatabaseHas('bidder_decision_notices', ['channel' => 'sms', 'status' => 'unconfirmed', 'accepted_at' => null]);
    }

    public function test_old_records_require_an_explicit_first_notice_and_log_mail_is_not_counted_as_sent(): void
    {
        $bidder = $this->addBidder('Legacy bidder', ['email' => 'past@example.test']);
        $bidder->update(['review_status' => 'qualified']);
        $this->save($bidder, 'qualified')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bidder_decision_notices', 0);
        config(['mail.default' => 'log']);
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bidder_decision_notices', ['channel' => 'email', 'status' => 'unavailable', 'accepted_at' => null]);
        config(['mail.default' => 'bidder_inbox']);
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->retryNotice($bidder)->assertSessionHasNoErrors();
        $this->assertCount(1, $this->inbox->messages());
    }

    public function test_invalid_contacts_wrong_project_and_unauthorized_staff_cannot_issue_notices(): void
    {
        $bidder = $this->addBidder('Sample bidder', ['email' => 'private@example.test']);
        $this->save($bidder, 'qualified', ['mobile_number' => '09170000003,09170000004'])->assertSessionHasErrors('mobile_number');
        $other = CompetitiveBiddingRecord::create(['reference_number' => 'CB-OTHER', 'project_title' => 'Other project']);
        $this->patch(route(self::ROUTES.'suppliers.update', [$other, $bidder]), ['review_status' => 'qualified'])->assertNotFound();
        $user = User::where('user_id', 'BACSEC-003')->firstOrFail();
        $user->update(['must_change_password' => false]);
        $this->actingAs($user);
        $this->save($bidder, 'qualified')->assertForbidden();
        $this->retryNotice($bidder)->assertForbidden();
        $this->assertDatabaseCount('bidder_decision_notices', 0);
        $this->assertSame('under_review', $bidder->fresh()->review_status);
        $this->assertCount(0, $this->inbox->messages());
    }

    public function test_database_worker_skips_an_old_contact_and_a_stale_form_cannot_replace_the_decision(): void
    {
        config(['queue.default' => 'database']);
        $bidder = $this->addBidder('Queue test bidder', ['email' => 'original@example.test']);
        $this->save($bidder, 'qualified', ['expected_revision' => 0])->assertSessionHasNoErrors();
        $this->save($bidder, 'qualified', ['expected_revision' => 1, 'email' => 'corrected@example.test'])->assertSessionHasNoErrors();
        $this->save($bidder, 'disqualified', ['expected_revision' => 0])->assertSessionHasErrors('review_status');
        $this->assertSame('qualified', $bidder->fresh()->review_status);
        $this->assertCount(0, $this->inbox->messages());
        $queue = Queue::connection('database');
        $this->assertSame(2, $queue->size('mail'));
        $queue->pop('mail')->fire();
        $this->assertCount(0, $this->inbox->messages());
        $queue->pop('mail')->fire();
        $this->assertSame('corrected@example.test', $this->inbox->messages()->sole()->getOriginalMessage()->getTo()[0]->getAddress());
        $this->assertSame(0, $queue->size('mail'));
        $this->assertDatabaseHas('bidder_decision_notices', ['supplier_id' => $bidder->id, 'channel' => 'email', 'status' => 'accepted', 'attempt' => 2]);
    }

    public function test_rolled_back_decisions_send_nothing(): void
    {
        $bidder = $this->addBidder('Transactional bidder', ['email' => 'transaction@example.test']);
        DB::beginTransaction();
        try {
            app(BidderDecisionNoticeService::class)->saveDecision($this->record, $bidder->id, ['review_status' => 'qualified'], $this->reviewer);
            $this->assertSame(1, BidderDecisionNotice::where('status', 'queued')->count());
            $this->assertCount(0, $this->inbox->messages());
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('bidder_decision_notices', 0);
        $this->assertSame('under_review', $bidder->fresh()->review_status);
        $this->assertCount(0, $this->inbox->messages());
    }

    private function addBidder(string $name, array $contacts = []): CompetitiveBiddingSupplier
    {
        $this->post(route(self::ROUTES.'suppliers.store', $this->record), ['supplier_name' => $name] + $contacts)
            ->assertSessionHasNoErrors()->assertRedirect();
        return $this->record->suppliers()->where('supplier_name', $name)->firstOrFail();
    }

    private function save(CompetitiveBiddingSupplier $bidder, string $status, array $fields = []): TestResponse
    {
        return $this->patch(route(self::ROUTES.'suppliers.update', [$this->record, $bidder]), ['review_status' => $status] + $fields);
    }

    private function retryNotice(CompetitiveBiddingSupplier $bidder): TestResponse
    {
        return $this->post(route(self::ROUTES.'suppliers.notify', [$this->record, $bidder]), ['expected_revision' => $bidder->fresh()->decision_revision]);
    }
}
