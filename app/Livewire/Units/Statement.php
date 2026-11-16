<?php

namespace App\Livewire\Units;

use App\Models\LedgerTransaction;
use App\Models\Payment;
use App\Models\Unit;
use App\Support\JDate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Morilog\Jalali\Jalalian;

/**
 * Per-unit financial statement (صورت‌حساب) for a chosen date window.
 *
 * Charges are grouped into Jalali seasons; special costs are listed on their
 * own; the unpaid debt carried from before the window is shown as the opening
 * balance. Debts and payments are two separate tables.
 */
#[Layout('layouts.app')]
class Statement extends Component
{
    private const SEASONS = ['بهار', 'تابستان', 'پاییز', 'زمستان'];

    private const SEASON_SPAN = ['فروردین تا خرداد', 'تیر تا شهریور', 'مهر تا آذر', 'دی تا اسفند'];

    private const DEBT_TYPES = ['charge', 'cost', 'expense'];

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
        $jy = (int) Jalalian::now()->getYear();
        $this->to = JDate::today();
        $this->from = $preset === 'all'
            ? ''
            : JDate::toPersianDigits(sprintf('%d/01/01', $jy)); // from 1 Farvardin of this year
    }

    public function render()
    {
        $uid = $this->unit->id;
        $fromG = $this->from ? JDate::toGregorian($this->from) : null;
        $toG = ($this->to ? JDate::toGregorian($this->to) : null) ?? JDate::toGregorian(JDate::today());

        // --- Opening balance: all debt minus all payments before the window ---
        $opening = 0;
        if ($fromG) {
            $priorDebit = (int) LedgerTransaction::where('unit_id', $uid)
                ->where('direction', 'debit')->whereIn('type', self::DEBT_TYPES)
                ->where('transaction_date', '<', $fromG)->sum('amount');
            $priorPaid = (int) Payment::where('unit_id', $uid)
                ->where('payment_date', '<', $fromG)->sum('amount');
            $opening = $priorDebit - $priorPaid;
        }

        // --- In-window debts: charges by season, costs individually ---
        $debitQuery = LedgerTransaction::where('unit_id', $uid)
            ->where('direction', 'debit')->whereIn('type', self::DEBT_TYPES)
            ->where('transaction_date', '<=', $toG)
            ->orderBy('transaction_date')->orderBy('id');
        if ($fromG) {
            $debitQuery->where('transaction_date', '>=', $fromG);
        }

        $seasons = [];
        $costs = [];
        foreach ($debitQuery->get() as $d) {
            $j = Jalalian::fromCarbon($d->transaction_date);
            if ($d->type === 'charge') {
                $s = intdiv($j->getMonth() - 1, 3);
                $key = $j->getYear().'-'.$s;
                if (! isset($seasons[$key])) {
                    $seasons[$key] = [
                        'amount' => 0,
                        'sort' => $d->transaction_date->format('Y-m-d'),
                        'title' => 'شارژ '.self::SEASONS[$s].' '.JDate::toPersianDigits((string) $j->getYear()).' · '.self::SEASON_SPAN[$s],
                    ];
                }
                $seasons[$key]['amount'] += (int) $d->amount;
            } else {
                $costs[] = [
                    'kind' => 'cost',
                    'title' => $d->description ?: 'هزینهٔ ویژه',
                    'date' => JDate::toJalali($d->transaction_date),
                    'sort' => $d->transaction_date->format('Y-m-d'),
                    'amount' => (int) $d->amount,
                ];
            }
        }

        $rows = [];
        if ($opening !== 0) {
            $rows[] = [
                'kind' => 'carry',
                'title' => 'مانده '.($opening > 0 ? 'بدهکار' : 'بستانکار').' ابتدای دوره',
                'date' => $this->from ?: '',
                'sort' => '',
                'amount' => $opening,
            ];
        }
        foreach ($seasons as $s) {
            $rows[] = [
                'kind' => 'charge',
                'title' => $s['title'],
                'date' => JDate::toJalali($s['sort']),
                'sort' => $s['sort'],
                'amount' => $s['amount'],
            ];
        }
        foreach ($costs as $c) {
            $rows[] = $c;
        }
        usort($rows, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        // --- In-window payments (date + amount only) ---
        $payQuery = Payment::where('unit_id', $uid)
            ->where('payment_date', '<=', $toG)
            ->orderBy('payment_date')->orderBy('id');
        if ($fromG) {
            $payQuery->where('payment_date', '>=', $fromG);
        }
        $payments = $payQuery->get()->map(fn ($p) => [
            'date' => JDate::toJalali($p->payment_date),
            'amount' => (int) $p->amount,
        ])->all();

        $totalDebit = (int) array_sum(array_column($rows, 'amount'));
        $totalPaid = (int) array_sum(array_column($payments, 'amount'));

        return view('livewire.units.statement', [
            'rows' => $rows,
            'payments' => $payments,
            'opening' => $opening,
            'totalDebit' => $totalDebit,
            'totalPaid' => $totalPaid,
            'balance' => $totalDebit - $totalPaid,
        ])->title('صورت‌حساب واحد '.$this->unit->number);
    }
}
