<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\PhilgepsPosting;
use App\Models\ProcurementDocument;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhilgepsMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_bac_secretariat_permission_controls_the_module(): void
    {
        $user = $this->bacSecretariatUser(withPermission: false);

        $this->actingAs($user)
            ->get(route('bac-secretariat.philgeps.index'))
            ->assertRedirect(route('dashboard'));

        $authorized = $this->bacSecretariatUser(withPermission: true);

        $this->actingAs($authorized)
            ->get(route('bac-secretariat.philgeps.index'))
            ->assertOk()
            ->assertSee('Open PhilGEPS')
            ->assertSee('Manual records');

        $this->actingAs($authorized)
            ->get(route('bac-secretariat.philgeps.create'))
            ->assertOk()
            ->assertSee('Related procurement document')
            ->assertSee('Proof of posting');
    }

    public function test_posted_record_links_a_purchase_plan_saves_private_proof_and_logs_the_change(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Manila'));

        $user = $this->bacSecretariatUser(withPermission: true);
        $document = ProcurementDocument::create([
            'tracking_number' => 'PT-PPMP-' . strtoupper(Str::random(8)),
            'document_type' => 'PPMP',
            'title' => 'Emergency response supplies',
            'fiscal_year' => 2026,
            'status' => ProcurementDocument::STATUS_PPMP_DRAFT,
        ]);

        $response = $this->actingAs($user)->post(route('bac-secretariat.philgeps.store'), [
            'related_document_type' => 'ppmp',
            'related_document_id' => $document->id,
            'project_title' => 'Emergency response supplies',
            'philgeps_reference_number' => '2026-12-TEST-01',
            'posting_date' => '2026-12-22',
            'closing_at' => '2026-12-24T09:00',
            'posting_url' => 'https://notices.philgeps.gov.ph/GEPSNONPILOT/Tender/notice.aspx',
            'status' => PhilgepsPosting::STATUS_POSTED,
            'remarks' => 'Manually posted and recorded.',
            'proof_of_posting' => UploadedFile::fake()->create('proof.pdf', 25, 'application/pdf'),
        ]);

        $posting = PhilgepsPosting::query()->firstOrFail();
        $response->assertRedirect(route('bac-secretariat.philgeps.show', $posting));

        $this->actingAs($user)
            ->get(route('bac-secretariat.philgeps.show', $posting))
            ->assertOk()
            ->assertSee('Proof of Posting')
            ->assertSee('Emergency response supplies');
        $this->actingAs($user)
            ->get(route('bac-secretariat.philgeps.edit', $posting))
            ->assertOk()
            ->assertSee('PaperTrail document');

        $this->assertSame(ProcurementDocument::class, $posting->related_document_type);
        $this->assertSame('2026-12-24 01:00:00', $posting->getRawOriginal('closing_at'));
        $this->assertSame(PhilgepsPosting::STATUS_CLOSING_SOON, $posting->monitoringStatus(Carbon::parse('2026-12-22 09:00:00', 'Asia/Manila')));
        $this->assertSame(PhilgepsPosting::STATUS_CLOSED, $posting->monitoringStatus(Carbon::parse('2026-12-24 09:00:00', 'Asia/Manila')));
        $this->assertDatabaseHas('document_attachments', [
            'attachable_type' => PhilgepsPosting::class,
            'attachable_id' => $posting->id,
            'disk' => 'local',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'PhilGEPS Monitoring',
            'action' => 'Posting Record Created',
            'target_id' => $posting->id,
        ]);

        $attachment = $posting->attachments()->firstOrFail();
        Storage::disk('local')->assertExists($attachment->file_path);
        $this->actingAs($user)
            ->get(route('bac-secretariat.philgeps.proof.download', [$posting, $attachment]))
            ->assertOk();

        $this->actingAs($user)
            ->patch(route('bac-secretariat.philgeps.update', $posting), [
                'related_document_type' => 'ppmp',
                'related_document_id' => $document->id,
                'project_title' => 'Emergency response supplies',
                'philgeps_reference_number' => '2026-12-TEST-01',
                'posting_date' => '2026-12-22',
                'closing_at' => '2026-12-24T09:00',
                'posting_url' => 'https://notices.philgeps.gov.ph/GEPSNONPILOT/Tender/notice.aspx',
                'status' => PhilgepsPosting::STATUS_POSTED,
                'remarks' => 'Corrected posting notes.',
            ])
            ->assertRedirect(route('bac-secretariat.philgeps.show', $posting));

        $this->assertSame('Corrected posting notes.', $posting->fresh()->remarks);
        $this->assertSame(1, $posting->attachments()->where('status', 'active')->count());
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'PhilGEPS Monitoring',
            'action' => 'Posting Record Updated',
            'target_id' => $posting->id,
        ]);

        Carbon::setTestNow();
    }

    public function test_posted_records_reject_non_philgeps_links_and_require_proof(): void
    {
        $user = $this->bacSecretariatUser(withPermission: true);
        $document = ProcurementDocument::create([
            'tracking_number' => 'PT-PPMP-' . strtoupper(Str::random(8)),
            'document_type' => 'PPMP',
            'title' => 'Office supply purchase',
            'fiscal_year' => 2026,
            'status' => ProcurementDocument::STATUS_PPMP_DRAFT,
        ]);

        $this->actingAs($user)
            ->from(route('bac-secretariat.philgeps.create'))
            ->post(route('bac-secretariat.philgeps.store'), [
                'related_document_type' => 'ppmp',
                'related_document_id' => $document->id,
                'project_title' => 'Office supply purchase',
                'philgeps_reference_number' => 'TEST-REF-02',
                'posting_date' => '2026-12-22',
                'closing_at' => '2026-12-24T09:00',
                'posting_url' => 'https://philgeps.gov.ph.evil.example/notice',
                'status' => PhilgepsPosting::STATUS_POSTED,
            ])
            ->assertSessionHasErrors(['posting_url', 'proof_of_posting']);

        $this->assertDatabaseCount('philgeps_postings', 0);
    }

    public function test_deadline_reminder_command_notifies_authorized_users_once_per_manila_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00', 'Asia/Manila'));
        $user = $this->bacSecretariatUser(withPermission: true);

        $posting = PhilgepsPosting::create([
            'related_document_type' => ProcurementDocument::class,
            'related_document_id' => 9999,
            'philgeps_reference_number' => 'REMINDER-TEST-01',
            'project_title' => 'Test project close deadline',
            'posting_date' => '2026-12-20',
            'closing_at' => Carbon::parse('2026-12-23 09:00:00', 'Asia/Manila')->setTimezone('UTC'),
            'posting_url' => 'https://notices.philgeps.gov.ph/notice/1',
            'status' => PhilgepsPosting::STATUS_POSTED,
            'created_by_user_id' => $user->id,
            'updated_by_user_id' => $user->id,
        ]);

        $this->artisan('philgeps:send-deadline-reminders')->assertExitCode(0);
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $user->id,
            'module' => 'PhilGEPS Monitoring',
            'related_type' => PhilgepsPosting::class,
            'related_id' => $posting->id,
        ]);
        $this->assertSame('2026-12-22', $posting->fresh()->last_reminder_date->format('Y-m-d'));

        $notificationCount = SystemNotification::query()->where('related_type', PhilgepsPosting::class)->where('related_id', $posting->id)->count();
        $this->artisan('philgeps:send-deadline-reminders')->assertExitCode(0);
        $this->assertSame($notificationCount, SystemNotification::query()->where('related_type', PhilgepsPosting::class)->where('related_id', $posting->id)->count());

        Carbon::setTestNow();
    }

    private function bacSecretariatUser(bool $withPermission): User
    {
        $role = Role::query()->firstOrCreate(
            ['code' => 'bac_secretariat'],
            [
                'name' => 'BAC Secretariat',
                'description' => 'Test role',
                'dashboard_route' => 'bac-secretariat.dashboard',
                'status' => Role::STATUS_ACTIVE,
                'is_system' => true,
            ],
        );

        $permission = Permission::query()->firstOrCreate(
            ['key' => 'philgeps.monitor'],
            [
                'name' => 'PhilGEPS Monitoring',
                'group' => 'PhilGEPS',
                'description' => 'Test permission',
            ],
        );

        if ($withPermission) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        } else {
            $role->permissions()->detach($permission->id);
        }

        return User::factory()->create([
            'user_id' => 'BACSEC-TEST-' . Str::upper(Str::random(10)),
            'role' => User::ROLE_BAC_SECRETARIAT,
            'role_id' => $role->id,
            'status' => User::STATUS_ACTIVE,
            'must_change_password' => false,
        ]);
    }
}
