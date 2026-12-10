<?php

namespace Tests\Feature;

use App\Actions\CreateOrganization;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Models\Building;
use App\Models\Unit;
use App\Support\DebtMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ReportSeasonCountTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_report_offers_three_seasons_and_shows_nine_month_columns(): void
    {
        // ۱۴۰۵/۰۸ (آبان) — autumn, so 3 seasons back = بهار + تابستان + پاییز.
        Carbon::setTestNow('2026-11-10');

        $admin = app(CreateOrganization::class)->handle('Org', 'Admin', '09120000001', 'secret123');
        $this->actingAs($admin);
        $building = Building::create(['name' => 'B', 'address' => 'x', 'city' => 'y']);
        Unit::create(['building_id' => $building->id, 'number' => '1']);

        Livewire::test(ReportsIndex::class)
            ->assertViewHas('countOptions', fn (array $options) => ($options[3] ?? null) === '۳ فصل')
            ->set('count', 3)
            ->assertSet('count', 3)
            ->assertViewHas('matrix', function (array $matrix) {
                $labels = array_column($matrix['periods'], 'label');
                $this->assertCount(9, $labels);
                $this->assertStringContainsString('فروردین', $labels[0]);
                $this->assertStringContainsString('آذر', $labels[8]);

                return true;
            })
            ->assertViewHas('exportParams', fn (array $params) => $params['count'] === 3);
    }

    public function test_three_seasons_spans_the_year_boundary_when_needed(): void
    {
        // ۱۴۰۵/۰۲ (اردیبهشت) — spring, so 3 seasons back starts at پاییز ۱۴۰۴.
        Carbon::setTestNow('2026-05-05');

        $labels = array_column(DebtMatrix::periods('seasonal', 3), 'label');

        $this->assertCount(9, $labels);
        $this->assertStringContainsString('مهر', $labels[0]);
        $this->assertStringContainsString('۱۴۰۴', $labels[0]);
        $this->assertStringContainsString('خرداد', $labels[8]);
        $this->assertStringContainsString('۱۴۰۵', $labels[8]);
    }
}
