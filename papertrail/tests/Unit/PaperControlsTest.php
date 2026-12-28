<?php

namespace Tests\Unit;

use App\Models\BacResolution;
use App\Models\DocumentAttachment;
use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Services\PaperSerial;
use App\Services\PoChecklist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaperControlsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.paper' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('paper');
    }

    public function test_codes_distinguish_types_and_reject_stale_or_invalid_numbers(): void
    {
        $service = new PaperSerial;
        foreach (['pr' => new ProcurementDocument, 'bac' => new BacResolution] as $type => $model) {
            $table = $model->getTable();
            DB::statement("CREATE TABLE $table (id INTEGER, document_type TEXT, document_reference_number TEXT, updated_at TEXT, deleted_at TEXT)");
            DB::table($table)->insert(['id' => 1, 'document_type' => 'PR', 'document_reference_number' => 'TEST', 'updated_at' => '2026-01-01 12:00:00']);
            $record = $model->findOrFail(1);
            $serial = $service->serial($record);
            $codes[] = $serial;
            $this->assertSame(20, strlen($serial));
            $this->assertNotEmpty($service->bars($serial));
            $this->assertStringContainsString($serial, view('partials.paper-serial', ['paper' => $record])->render());
            $this->assertStringContainsString('Record code matches', $service->verify($type, 1, $serial)->getContent());
            $this->get(route('paper.verify', [$type, 1, $serial]))->assertOk();
            DB::table($table)->update(['updated_at' => '2026-02-01 12:00:00']);
            $this->get(route('paper.verify', [$type, 1, $serial]))->assertNotFound();
        }
        $this->assertNotSame(...$codes);
    }

    public function test_missing_duplicate_and_changed_evidence_block_advancement(): void
    {
        Storage::fake('local');
        $table = (new DocumentAttachment)->getTable();
        DB::statement("CREATE TABLE $table (id INTEGER, attachable_type TEXT, attachable_id INTEGER, status TEXT, disk TEXT, attachment_category TEXT, file_path TEXT, file_hash TEXT, deleted_at TEXT)");
        $order = (new PurchaseOrder)->forceFill(['id' => 9, 'status' => 'draft']);
        $order->exists = true;
        $check = new PoChecklist;
        $check->enforce($order);
        $order->status = 'pending_control';
        foreach (PoChecklist::FILES as $key => $label) {
            try {
                $order->save();
                $this->fail('Missing evidence accepted');
            } catch (ValidationException $e) {
                $this->assertStringContainsString($label, implode(' ', $e->errors()['attachments']));
            }
            Storage::disk('local')->put($key, $label);
            DB::table($table)->insert(['attachable_type' => PurchaseOrder::class, 'attachable_id' => 9, 'status' => DocumentAttachment::STATUS_ACTIVE, 'disk' => 'local', 'attachment_category' => $key, 'file_path' => $key, 'file_hash' => hash('sha256', $label)]);
        }
        $check->enforce($order);
        Storage::disk('local')->put($key, 'changed');
        $this->assertFalse($check->checks($order)[$key]['complete']);
        DB::table($table)->where('attachment_category', $key)->update(['file_path' => 'philgeps_certificate', 'file_hash' => hash('sha256', 'PhilGEPS Certificate')]);
        $this->expectException(ValidationException::class);
        $check->enforce($order);
    }
}
