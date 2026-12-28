<?php

namespace Tests\Feature;

use App\Models\AbstractQuotation;
use App\Services\AbstractPriceComparison;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AbstractPriceComparisonTest extends TestCase
{
    private const NAMES = ['supplier_1_name' => 'Alpha', 'supplier_2_name' => 'Beta', 'supplier_3_name' => 'Gamma'];

    private const YES = ['assessment' => 'responsive', 'reference' => 'BAC-test'];

    private const ROW = ['name_of_goods_services' => 'Paper', 'quantity' => '10', 'supplier_1_amount' => '5,000', 'supplier_2_amount' => '4800', 'supplier_3_amount' => '4900'];

    private function compare(array $rows, array $terms): array
    {
        return app(AbstractPriceComparison::class)->calculate($rows, self::NAMES, $terms);
    }

    public function test_discount_changes_rank_and_uses_whole_offer(): void
    {
        $result = $this->compare([self::ROW], [1 => self::YES + ['discount' => '5'], 2 => self::YES, 3 => self::YES]);
        $this->assertSame('Alpha', $result['lowest_supplier_name']);
        $this->assertSame('47500.00', $result['lowest_total_amount']);
        $this->assertSame('48000.00', $result['items'][0]['total_lowest_price']);
        $this->assertSame([1, 2, 3, null, null], array_column($result['suppliers']['comparison']['offers'], 'rank'));
    }

    public function test_fractional_lines_and_discount_round_half_up(): void
    {
        $item = ['name_of_goods_services' => 'Cable', 'quantity' => '1.5', 'supplier_1_amount' => '0.03'];
        $result = $this->compare([$item, $item], [1 => self::YES + ['discount' => '5']]);
        $this->assertSame('0.05', $result['items'][0]['total_lowest_price']);
        $this->assertSame('0.09', $result['lowest_total_amount']);
    }

    public function test_missing_prices_are_excluded_and_ties_are_shared(): void
    {
        $result = $this->compare([self::ROW, ['name_of_goods_services' => 'Pen', 'quantity' => '1', 'supplier_1_amount' => '100', 'supplier_2_amount' => '2100']], [1 => self::YES, 2 => self::YES, 3 => self::YES]);
        $offers = $result['suppliers']['comparison']['offers'];
        $this->assertSame([1, 1, null, null, null], array_column($offers, 'rank'));
        $this->assertTrue($offers[1]['tie']);
        $this->assertFalse($offers[3]['complete']);
        $this->assertNull($result['lowest_supplier_name']);
    }

    public function test_pending_lower_offer_requires_review_and_rejected_offer_cannot_win(): void
    {
        $this->assertNull($this->compare([self::ROW], [3 => self::YES])['lowest_supplier_name']);
        $result = $this->compare([self::ROW], [2 => ['assessment' => 'non-responsive'] + self::YES, 3 => self::YES]);
        $this->assertSame('Gamma', $result['lowest_supplier_name']);
        $this->assertSame('49000.00', $result['lowest_total_amount']);
    }

    public function test_invalid_inputs_are_rejected(): void
    {
        foreach ([[1 => ['assessment' => 'responsive']], [1 => ['discount' => '100']], [1 => ['discount' => '-1']], [1 => ['discount' => '1.234']]] as $terms) {
            try {
                $this->compare([self::ROW], $terms);
                $this->fail('Invalid terms accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('comparison', $e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $this->compare([['supplier_1_amount' => '1,00'] + self::ROW], []);
    }

    public function test_both_editors_ignore_forged_totals_and_render_saved_evaluations(): void
    {
        config(['database.connections.pricing' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('pricing');
        DB::statement('CREATE TABLE users (id INTEGER, user_id TEXT, status TEXT, deleted_at TEXT)');
        foreach (['HeadOffice' => 'head-office', 'BacSecretariat' => 'bac-secretariat'] as $namespace => $view) {
            $controller = app("App\\Http\\Controllers\\{$namespace}\\AbstractController");
            $request = Request::create('/', 'POST', self::NAMES + [
                'terms' => [1 => self::YES + ['discount' => '5']],
                'items_json' => json_encode([self::ROW + ['total_lowest_price' => '1']]),
                'suppliers_json' => '{"supplier_1_total":"1"}',
                'document_html' => '<table id="abstractEditor"><tr><td data-field="supplier_1_total">1</td><td data-field="lowest_total_amount">1</td></tr></table>',
                'lowest_total_amount' => '1', 'lowest_supplier_name' => 'Wrong',
            ]);
            $data = (new \ReflectionMethod($controller, 'validatedAbstract'))->invoke($controller, $request, false, new AbstractQuotation);
            $payload = (new \ReflectionMethod($controller, 'payload'))->invoke($controller, $data, null, null, null);
            $this->assertSame('47500.00', $payload['lowest_total_amount']);
            $this->assertSame('Alpha', $payload['lowest_supplier_name']);
            $this->assertSame('47500.00', $payload['suppliers_json']['supplier_1_total']);
            $this->assertSame('48000.00', $payload['items_json'][0]['total_lowest_price']);
            $this->assertSame(2, substr_count($payload['document_html'], '47,500.00'));
            foreach (['edit', 'show'] as $mode) {
                $html = view($view.'.abstracts.partials.abstract-excel-form', [
                    'abstract' => new AbstractQuotation($payload), 'sourceDocument' => null, 'sourceRfq' => null,
                    'sourceResolution' => null, 'signatoryUsers' => collect(), 'mode' => $mode,
                ])->render();
                $this->assertStringContainsString('Lowest responsive offer · Alpha', $html);
                $this->assertSame($mode === 'edit', str_contains($html, 'name="terms[1][discount]"'));
            }
        }
    }
}
