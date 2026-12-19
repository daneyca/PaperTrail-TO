<?php

namespace Tests\Feature;

use App\Http\Controllers\BacSecretariat\AnnualProcurementPlanController;
use App\Models\AnnualProcurementPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class AppSignatoryNamesTest extends TestCase
{
    use RefreshDatabase;

    public function test_linked_duties_print_the_persons_name_and_an_office_label_is_left_blank(): void
    {
        $main = User::factory()->create(['user_id' => 'NAME-HEAD', 'role' => User::ROLE_HEAD_OFFICE,
            'name' => 'Office of Testing', 'document_printed_name' => 'Assigned Officer']);
        $duty = User::factory()->create(['user_id' => 'NAME-DUTY', 'role' => User::ROLE_BAC_MEMBER,
            'principal_user_id' => $main->id, 'name' => 'BAC Member']);
        $this->assertSame('Assigned Officer', $duty->documentSignerName());
        $main->update(['document_printed_name' => null]);
        $this->assertNull($duty->fresh()->documentSignerName());
    }

    public function test_selected_role_provides_the_printed_name_and_account(): void
    {
        User::factory()->create(['user_id' => 'MBO-001', 'role' => User::ROLE_BUDGET, 'document_printed_name' => 'Budget Signer', 'status' => User::STATUS_ACTIVE]);
        $method = new ReflectionMethod(AnnualProcurementPlanController::class, 'signatories');
        $method->setAccessible(true);
        $signatories = $method->invoke(app(AnnualProcurementPlanController::class), [
            'approved_by' => ['title' => 'Budget Officer', 'name' => 'Typed elsewhere'],
        ]);
        $this->assertSame('Budget Signer', $signatories['approved_by']['name']);
        $this->assertSame('MBO-001', $signatories['approved_by']['account_code']);
    }

    public function test_mayor_is_prefilled_and_locked_or_printed_records_keep_their_saved_name(): void
    {
        $mayor = User::factory()->create(['user_id' => 'MO-001', 'role' => User::ROLE_HEAD_OFFICE, 'name' => 'Office of the Municipal Mayor',
            'document_printed_name' => 'Rod Ivan Cuares Pano', 'status' => User::STATUS_ACTIVE]);
        $this->assertStringContainsString('Rod Ivan Cuares Pano', $this->renderForm('create'));
        $mayor->update(['document_printed_name' => 'Successor Name']);
        $saved = ['approved_by' => ['name' => 'Rod Ivan Cuares Pano', 'title' => 'Municipal Mayor']];
        $this->assertStringContainsString('Successor Name', $this->renderForm('create'));
        foreach ([$this->renderForm('print', $saved), $this->renderForm('edit', $saved, true)] as $html) {
            $this->assertStringContainsString('Rod Ivan Cuares Pano', $html);
            $this->assertStringNotContainsString('Successor Name', $html);
        }
    }

    private function renderForm(string $mode, array $signatories = [], bool $locked = false): string
    {
        $app = new AnnualProcurementPlan([
            'fiscal_year' => 2026,
            'items_json' => [],
            'signatories_json' => $signatories,
        ]);

        return view('bac-secretariat.app.partials.app-landscape-form', [
            'app' => $app,
            'mode' => $mode,
            'signatoriesLocked' => $locked,
        ])->render();
    }
}
