<?php

namespace Tests\Unit;

use App\Services\Research\OcrMetrics as M;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OcrResearchTest extends TestCase
{
    public function test_artificial_unicode_and_whitespace(): void
    {
        $this->assertSame('É ₱1.20', M::normalize(" E\u{301}\n  ₱1.20 "));
        $this->assertSame(1, M::compare('A', 'a')['char_sub']);
        $this->assertSame(1, M::compare('₱', 'x')['char_reference']);
        $this->assertSame(0, M::compare("A\tB", 'A B')['word_errors']);
    }

    public function test_artificial_edit_counts(): void
    {
        $x = M::compare('kitten', 'sitting');
        $this->assertSame(2, $x['char_sub']);
        $this->assertSame(1, $x['char_ins']);
        $this->assertEquals(50, M::rates($x)['cer_pct']);
        $this->assertSame(1, M::compare('one two', 'one')['word_del']);
        $this->assertSame(1, M::compare('one', 'one two')['word_ins']);
        $this->assertSame(1, $x['word_sub']);
        $this->assertSame(3, M::compare('a b', '')['char_del']);
        $this->assertEquals(-100, M::rates(M::compare('a', 'abc'))['character_accuracy_pct']);
        $this->expectException(\InvalidArgumentException::class);
        M::compare('  ', 'a');
    }

    public function test_artificial_fields(): void
    {
        $this->assertSame(['document_number' => 'correct', 'office' => 'missing', 'total_amount' => 'incorrect', 'supplier' => 'unexpected'],
            M::fields(['document_number' => '001', 'office' => 'X', 'total_amount' => '1.00'], ['document_number' => '001', 'total_amount' => '1', 'supplier' => 'Y']));
        $this->assertNull(M::rates([])['field_accuracy_pct']);
    }

    public function test_private_import_with_artificial_strings_only(): void
    {
        $old = storage_path();
        $tmp = $old.'/framework/testing/ocr-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($tmp);
        try {
            $this->artisan('papertrail:evaluate-ocr --init')->assertSuccessful();
            $root = "$tmp/app/private/ocr-evaluation";
            foreach (['PR001' => 'abc', 'PR002' => 'd', 'PR003' => 'abc', 'PR004' => 'z'] as $id => $text) {
                File::append("$root/inventory.csv", "$id,$id,Clear,1,png,yes,yes,".($id === 'PR002' ? 'failed' : 'ok').",artificial,unit,none,2026-01-01,1\n");
                if ($id === 'PR004') {
                    continue;
                }
                File::put("$root/scans/$id.png", $text);
                File::put("$root/references/$id.txt", $text);
                File::put("$root/expected/$id.json", '{"office":"A"}');
            }
            File::put("$root/outputs/PR001.txt", 'abc');
            File::put("$root/actual/PR001.json", '{"office":"A"}');
            $this->artisan('papertrail:evaluate-ocr')->assertExitCode(1);
            $dir = File::directories("$root/results")[0];
            $this->assertCount(6, File::files($dir));
            [$keys,$values] = array_map('str_getcsv', file("$dir/OCR_Overall_Summary.csv", FILE_IGNORE_NEW_LINES));
            $summary = array_combine($keys, $values);
            $this->assertEquals(25, $summary['cer_pct']);
            $this->assertEquals(50, $summary['wer_pct']);
            $this->assertEquals(50, $summary['field_accuracy_pct']);
            $log = File::get("$dir/OCR_Testing_Log.txt");
            $this->assertStringContainsString('duplicate', $log);
            $this->assertStringContainsString('missing_scan', $log);
        } finally {
            $this->app->useStoragePath($old);
            File::deleteDirectory($tmp);
        }
    }
}
