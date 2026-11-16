<?php

namespace App\Support;

use App\Models\LedgerTransaction;
use App\Models\Payment;
use App\Models\Unit;
use Morilog\Jalali\Jalalian;

/**
 * Builds a per-unit financial statement for a Jalali date window.
 *
 * Charges are grouped into Jalali seasons; special costs are listed on their
 * own; debt owed from before the window is folded into an opening balance.
 * Shared by the Livewire page and the PDF export so both stay identical.
 */
class UnitStatement
{
    private const SEASONS = ['بهار', 'تابستان', 'پاییز', 'زمستان'];

    private const SEASON_SPAN = ['فروردین تا خرداد', 'تیر تا شهریور', 'مهر تا آذر', 'دی تا اسفند'];

    private const DEBT_TYPES = ['charge', 'cost', 'expense'];

    private const KIND_LABEL = ['carry' => 'انتقالی', 'charge' => 'شارژ فصلی', 'cost' => 'هزینهٔ ویژه'];

    /**
     * @return array{from:?string,to:string,rows:array<int,array>,payments:array<int,array>,opening:int,totalDebit:int,totalPaid:int,balance:int}
     */
    public static function build(Unit $unit, ?string $fromJalali, ?string $toJalali): array
    {
        $uid = $unit->id;
        $fromG = $fromJalali ? JDate::toGregorian($fromJalali) : null;
        // An empty "to" means no upper bound (include everything, future-dated
        // charges included); otherwise cap at the chosen day.
        $toG = $toJalali ? JDate::toGregorian($toJalali) : null;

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
            ->orderBy('transaction_date')->orderBy('id');
        if ($fromG) {
            $debitQuery->where('transaction_date', '>=', $fromG);
        }
        if ($toG) {
            $debitQuery->where('transaction_date', '<=', $toG);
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
                'date' => $fromJalali ?: '',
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
            ->orderBy('payment_date')->orderBy('id');
        if ($fromG) {
            $payQuery->where('payment_date', '>=', $fromG);
        }
        if ($toG) {
            $payQuery->where('payment_date', '<=', $toG);
        }
        $payments = $payQuery->get()->map(fn ($p) => [
            'date' => JDate::toJalali($p->payment_date),
            'amount' => (int) $p->amount,
        ])->all();

        $totalDebit = (int) array_sum(array_column($rows, 'amount'));
        $totalPaid = (int) array_sum(array_column($payments, 'amount'));

        return [
            'from' => $fromJalali ?: null,
            'to' => $toJalali,
            'rows' => $rows,
            'payments' => $payments,
            'opening' => $opening,
            'totalDebit' => $totalDebit,
            'totalPaid' => $totalPaid,
            'balance' => $totalDebit - $totalPaid,
        ];
    }

    public static function kindLabel(string $kind): string
    {
        return self::KIND_LABEL[$kind] ?? '';
    }
}
