@php
    use App\Support\Fmt;
    use App\Support\JDate;
    use App\Support\UnitStatement;

    $bal = $s['balance'];
    $state = $bal > 0 ? 'بدهکار' : ($bal < 0 ? 'بستانکار' : 'تسویه');
    $stateColor = $bal > 0 ? '#dc2626' : ($bal < 0 ? '#16a34a' : '#71717a');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; direction: rtl; color: #18181b; }
        h2 { text-align: center; font-size: 15px; margin: 0 0 3px; }
        .sub { text-align: center; font-size: 10px; color: #71717a; margin-bottom: 12px; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        .summary td { padding: 6px 9px; border: 0.5px solid #e4e4e7; }
        .summary .k { color: #52525b; }
        .summary .v { text-align: left; font-weight: bold; }
        table.rows { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 14px; }
        table.rows th { background: #5b5bd6; color: #fff; padding: 6px; font-size: 10.5px; }
        table.rows td { border: 0.5px solid #d7d7df; padding: 5px 7px; text-align: center; }
        table.rows td.desc { text-align: right; }
        table.rows td.num { text-align: left; }
        .lbl { color: #8a8a93; font-size: 8.5px; }
        .foot td { font-weight: bold; background: #f4f4f6; }
        .sec { font-size: 12px; font-weight: bold; margin: 0 0 5px; }
        .muted { text-align: center; font-size: 8px; color: #a1a1aa; margin-top: 8px; }
    </style>
</head>
<body>
    <h2>صورت‌حساب واحد {{ Fmt::fa($unit->number) }}</h2>
    <div class="sub">
        {{ $unit->building->name }} —
        @if($s['from']){{ Fmt::fa($s['from']) }}@else از ابتدا @endif تا @if($s['to']){{ Fmt::fa($s['to']) }}@else کنون @endif
        · مبالغ به {{ Fmt::currency() }}
    </div>

    <table class="summary">
        <tr>
            <td class="k">کل بدهی (با مانده قبل)</td>
            <td class="v">{{ Fmt::money($s['totalDebit']) }} {{ Fmt::currency() }}</td>
            <td class="k">کل پرداختی</td>
            <td class="v" style="color:#16a34a">{{ Fmt::money($s['totalPaid']) }} {{ Fmt::currency() }}</td>
            <td class="k">مانده حساب</td>
            <td class="v" style="color:{{ $stateColor }}">{{ Fmt::money($bal) }} {{ Fmt::currency() }} ({{ $state }})</td>
        </tr>
    </table>

    <div class="sec">بدهی‌ها</div>
    <table class="rows">
        <thead>
            <tr><th style="width:90px">تاریخ</th><th>شرح</th><th style="width:120px">مبلغ ({{ Fmt::currency() }})</th></tr>
        </thead>
        <tbody>
            @forelse($s['rows'] as $r)
                <tr>
                    <td>{{ Fmt::fa($r['date']) }}</td>
                    <td class="desc">{{ $r['title'] }} <span class="lbl">({{ UnitStatement::kindLabel($r['kind']) }})</span></td>
                    <td class="num">{{ Fmt::money($r['amount']) }}@if($r['kind'] === 'carry' && $r['amount'] < 0) <span class="lbl">(بستانکار)</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="3">بدهی‌ای در این بازه ثبت نشده است</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="foot"><td colspan="2" style="text-align:right">جمع کل بدهی</td><td class="num">{{ Fmt::money($s['totalDebit']) }}</td></tr>
        </tfoot>
    </table>

    <div class="sec">پرداخت‌ها</div>
    <table class="rows">
        <thead>
            <tr><th style="width:140px">تاریخ</th><th>مبلغ ({{ Fmt::currency() }})</th></tr>
        </thead>
        <tbody>
            @forelse($s['payments'] as $p)
                <tr><td>{{ Fmt::fa($p['date']) }}</td><td class="num">{{ Fmt::money($p['amount']) }}</td></tr>
            @empty
                <tr><td colspan="2">پرداختی در این بازه ثبت نشده است</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="foot"><td style="text-align:right">جمع کل پرداختی</td><td class="num">{{ Fmt::money($s['totalPaid']) }}</td></tr>
        </tfoot>
    </table>

    <div class="muted">تاریخ تولید گزارش: {{ JDate::today() }}</div>
</body>
</html>
