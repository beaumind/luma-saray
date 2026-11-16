<?php

namespace App\Livewire\Units;

use App\Models\Unit;
use App\Support\JDate;
use App\Support\UnitStatement;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Morilog\Jalali\Jalalian;

/**
 * Per-unit financial statement (صورت‌حساب) for a chosen Jalali date window.
 * The heavy lifting lives in {@see UnitStatement} so the PDF export matches.
 */
#[Layout('layouts.app')]
class Statement extends Component
{
    public Unit $unit;

    /** Jalali Y/m/d bounds; $from empty means "from the beginning". */
    public string $from = '';

    public string $to = '';

    public function mount(Unit $unit): void
    {
        $this->unit = $unit->load('building');
        $this->setRange('year');
    }

    public function setRange(string $preset): void
    {
        if ($preset === 'all') {
            $this->from = '';
            $this->to = '';

            return;
        }

        // The whole current Jalali year: 1 Farvardin → end of Esfand, so every
        // charge issued this year is counted (not cut off at today's date).
        $jy = (int) Jalalian::now()->getYear();
        [, $yearEnd] = JDate::gregorianYearRange($jy);
        $this->from = JDate::toPersianDigits(sprintf('%d/01/01', $jy));
        $this->to = JDate::toJalali($yearEnd->copy()->subDay());
    }

    public function render()
    {
        $s = UnitStatement::build($this->unit, $this->from ?: null, $this->to ?: null);

        return view('livewire.units.statement', $s)
            ->title('صورت‌حساب واحد '.$this->unit->number);
    }
}
