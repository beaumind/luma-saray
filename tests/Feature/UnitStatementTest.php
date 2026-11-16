<?php

namespace Tests\Feature;

use App\Actions\CreateOrganization;
use App\Livewire\Units\Statement;
use App\Models\Building;
use App\Models\Expense;
use App\Models\Unit;
use App\Services\LedgerService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UnitStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_statement_groups_charges_by_season_and_carries_the_opening_debt(): void
    {
        $admin = app(CreateOrganization::class)->handle('Org', 'Admin', '09120000011', 'secret123');
        $this->actingAs($admin);

        $building = Building::create(['name' => 'B', 'address' => 'x', 'city' => 'y']);
        $unit = Unit::create(['building_id' => $building->id, 'number' => '10']);

        $ledger = app(LedgerService::class);

        // BEFORE the window: فروردین ۱۴۰۵ charge, left unpaid → opening debt of 5,000,000.
        $ledger->recordCharge($unit, 5_000_000, 'شارژ فروردین', '2026-03-21');

        // IN the window (summer 1405): three monthly charges = one season of 18,000,000.
        $ledger->recordCharge($unit, 6_000_000, 'شارژ تیر', '2026-06-22');
        $ledger->recordCharge($unit, 6_000_000, 'شارژ مرداد', '2026-07-23');
        $ledger->recordCharge($unit, 6_000_000, 'شارژ شهریور', '2026-08-23');

        // A special cost in the window.
        $expense = Expense::create([
            'building_id' => $building->id, 'created_by' => $admin->id,
            'title' => 'سرویس آسانسور', 'amount' => 2_000_000, 'expense_date' => '2026-07-01',
            'distribution' => 'all_units', 'responsible' => 'owner',
        ]);
        $ledger->recordCost($unit, 2_000_000, 'سهم هزینه: سرویس آسانسور', '2026-07-01', $expense->id);

        // One payment in the window.
        app(PaymentService::class)->register($unit, ['amount' => 10_000_000, 'payment_date' => '2026-06-25']);

        Livewire::test(Statement::class, ['unit' => $unit])
            ->set('from', '1405/04/01')
            ->set('to', '1405/09/01')
            ->assertViewHas('opening', 5_000_000)
            ->assertViewHas('totalDebit', 25_000_000)   // 5M carry + 18M season + 2M cost
            ->assertViewHas('totalPaid', 10_000_000)
            ->assertViewHas('balance', 15_000_000)
            ->assertViewHas('rows', function (array $rows) {
                // carry + one season row + one cost row
                $this->assertCount(3, $rows);
                $kinds = array_column($rows, 'kind');
                $this->assertContains('carry', $kinds);
                $this->assertContains('charge', $kinds);
                $this->assertContains('cost', $kinds);

                $season = collect($rows)->firstWhere('kind', 'charge');
                $this->assertSame(18_000_000, $season['amount']);
                $this->assertStringContainsString('تابستان', $season['title']);

                return true;
            });
    }

    public function test_all_range_has_no_opening_carry(): void
    {
        $admin = app(CreateOrganization::class)->handle('Org', 'Admin', '09120000012', 'secret123');
        $this->actingAs($admin);

        $building = Building::create(['name' => 'B', 'address' => 'x', 'city' => 'y']);
        $unit = Unit::create(['building_id' => $building->id, 'number' => '5']);

        app(LedgerService::class)->recordCharge($unit, 6_000_000, 'شارژ تیر', '2026-06-22');

        Livewire::test(Statement::class, ['unit' => $unit])
            ->call('setRange', 'all')
            ->assertViewHas('opening', 0)
            ->assertViewHas('totalDebit', 6_000_000)
            ->assertViewHas('rows', function (array $rows) {
                $this->assertNotContains('carry', array_column($rows, 'kind'));

                return true;
            });
    }
}
