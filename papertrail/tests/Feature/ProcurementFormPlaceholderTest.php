<?php

namespace Tests\Feature;

use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Models\AbstractQuotation;
use App\Models\Rfq;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementFormPlaceholderTest extends TestCase
{
    use RefreshDatabase;

    public function test_pr_placeholders_render_without_replacing_existing_values(): void
    {
        $html = view('head-office.pr._sheet', [
            'document' => new ProcurementDocument(['department_name' => 'Planning Office']),
            'items' => collect([[
                'stock_no' => 'SKU-1',
                'unit_of_issue' => 'Box',
                'description' => 'Saved item description',
                'quantity' => '2',
                'estimated_unit_cost' => '12.50',
            ]]),
            'mode' => 'edit',
            'user' => null,
            'office' => null,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();

        $xpath = $this->xpath($html);
        $stock = $xpath->query('//input[@name="items[0][stock_no]"]')->item(0);
        $description = $xpath->query('//textarea[@name="items[0][description]"]')->item(0);

        $this->assertSame('Enter stock number', $stock->getAttribute('placeholder'));
        $this->assertSame('SKU-1', $stock->getAttribute('value'));
        $this->assertSame('Enter item description', $description->getAttribute('placeholder'));
        $this->assertSame('Saved item description', trim($description->textContent));
        $this->assertSame('State the official purpose of this Purchase Request.', $xpath->query('//textarea[@name="purpose"]')->item(0)->getAttribute('placeholder'));
    }

    public function test_ppmp_and_app_item_fields_show_hints_and_keep_saved_values(): void
    {
        $ppmpHtml = view('head-office.ppmp._official-form', [
            'document' => new ProcurementDocument(['fiscal_year' => 2026, 'ppmp_plan_type' => 'indicative']),
            'items' => collect([['general_description' => 'Saved project', 'estimated_budget' => '1250.00']]),
            'mode' => 'create',
            'user' => null,
            'office' => null,
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $ppmpXpath = $this->xpath($ppmpHtml);
        $project = $ppmpXpath->query('//textarea[@name="items[0][general_description]"]')->item(0);
        $budget = $ppmpXpath->query('//input[@name="items[0][estimated_budget]"]')->item(0);

        $this->assertSame('Enter project or procurement description', $project->getAttribute('placeholder'));
        $this->assertSame('Saved project', trim($project->textContent));
        $this->assertSame('Enter estimated budget', $budget->getAttribute('placeholder'));
        $this->assertSame('1250.00', $budget->getAttribute('value'));

        $appHtml = view('annual-procurement-plans.partials.item-row', [
            'index' => 0,
            'item' => ['project_title' => 'Saved APP project', 'end_user_unit' => 'Planning Office'],
            'options' => [
                'categories' => ['general_requirements' => 'General Requirements'],
                'modes' => ['Small Value Procurement'],
                'earlyProcurementOptions' => ['Yes', 'No'],
                'fundSources' => ['General Fund'],
            ],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $appXpath = $this->xpath($appHtml);
        $title = $appXpath->query('//textarea[@name="items[0][project_title]"]')->item(0);
        $this->assertSame('Enter project title', $title->getAttribute('placeholder'));
        $this->assertSame('Saved APP project', trim($title->textContent));
    }

    public function test_purchase_order_and_inspection_fields_show_clear_hints(): void
    {
        $po = (new PurchaseOrder([
            'po_number' => 'PO-TEST-001',
            'supplier_name' => 'Saved supplier',
            'items_json' => [['description' => 'Saved PO item']],
        ]))
            ->setRelation('items', collect())
            ->setRelation('sourcePrDocument', null)
            ->setRelation('sourceAbstract', null);

        foreach (['head-office', 'bac-secretariat'] as $workspace) {
            $html = view($workspace . '.purchase-orders.partials.purchase-order-excel-form', [
                'po' => $po,
                'sourceDocument' => null,
                'sourceAbstract' => null,
                'mode' => 'edit',
            ])->render();
            $xpath = $this->xpath($html);
            $supplier = $xpath->query('//*[@data-field="supplier_name"]')->item(0);
            $description = $xpath->query('//*[@data-column="description"]')->item(0);

            $this->assertSame('Enter supplier name', $supplier->getAttribute('data-placeholder'));
            $this->assertSame('Saved supplier', trim($supplier->textContent));
            $this->assertSame('Enter item description', $description->getAttribute('data-placeholder'));
            $this->assertSame('Saved PO item', trim($description->textContent));
        }

        $inspectionHtml = view('head-office.inspection.partials.field', [
            'name' => 'invoice_number',
            'label' => 'Invoice number',
            'value' => 'INV-123',
        ])->render();
        $inspectionInput = $this->xpath($inspectionHtml)->query('//input[@name="invoice_number"]')->item(0);

        $this->assertSame('Enter invoice number', $inspectionInput->getAttribute('placeholder'));
        $this->assertSame('INV-123', $inspectionInput->getAttribute('value'));
    }

    public function test_rfq_and_abstract_item_cells_have_placeholders_in_both_workspaces(): void
    {
        $rfq = new Rfq([
            'rfq_number' => 'RFQ-2026-001',
            'supplier_name' => 'Saved supplier',
            'items_json' => [[
                'item_no' => '1',
                'description' => 'Saved RFQ item',
                'quantity' => '2',
                'unit_of_issue' => 'Boxes',
                'unit_price' => '15.00',
                'total' => '30.00',
            ]],
        ]);
        $abstract = new AbstractQuotation([
            'items_json' => [[
                'item_no' => '1',
                'name_of_goods_services' => 'Saved abstract item',
                'quantity' => '2',
                'unit_of_measure' => 'Boxes',
                'supplier_1_amount' => '15.00',
                'total_lowest_price' => '15.00',
            ]],
        ]);

        foreach (['head-office', 'bac-secretariat'] as $workspace) {
            $rfqHtml = view($workspace . '.rfqs.partials.rfq-excel-form', [
                'rfq' => $rfq,
                'sourceDocument' => null,
                'sourceResolution' => null,
                'mode' => 'show',
            ])->render();
            $rfqXpath = $this->xpath($rfqHtml);
            $rfqDescription = $rfqXpath->query('//*[@data-column="description"]')->item(0);

            $this->assertSame('Enter item description', $rfqDescription->getAttribute('data-placeholder'));
            $this->assertSame('Saved RFQ item', trim($rfqDescription->textContent));

            $rfqWithSavedHtml = new Rfq([
                'rfq_number' => 'RFQ-2026-002',
                'document_html' => '<table><tr class="rfq-item-row" data-row="0"><td class="rfq-cell rfq-item-cell rfq-description-cell" data-column="description" data-row="0">Saved older row</td></tr></table>',
            ]);
            $savedRfqHtml = view($workspace . '.rfqs.partials.rfq-excel-form', [
                'rfq' => $rfqWithSavedHtml,
                'sourceDocument' => null,
                'sourceResolution' => null,
                'mode' => 'show',
            ])->render();
            $savedRfqXpath = $this->xpath($savedRfqHtml);
            $normalizedBlankRow = $savedRfqXpath->query('//*[@data-column="description" and @data-placeholder="Enter item description"]')->item(0);

            $this->assertNotNull($normalizedBlankRow);

            $abstractHtml = view($workspace . '.abstracts.partials.abstract-excel-form', [
                'abstract' => $abstract,
                'sourceDocument' => null,
                'sourceRfq' => null,
                'sourceResolution' => null,
                'mode' => 'show',
            ])->render();
            $abstractXpath = $this->xpath($abstractHtml);
            $abstractDescription = $abstractXpath->query('//*[@data-column="name_of_goods_services"]')->item(0);

            $this->assertSame('Enter goods or service', $abstractDescription->getAttribute('data-placeholder'));
            $this->assertSame('Saved abstract item', trim($abstractDescription->textContent));
        }
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
