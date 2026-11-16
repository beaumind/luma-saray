@php
    use App\Support\Fmt;

    $chip = [
        'carry'  => ['bg' => '#fdf0d5', 'fg' => '#b4791a', 'label' => 'انتقالی'],
        'charge' => ['bg' => '#eef0fb', 'fg' => '#5b5bd6', 'label' => 'شارژ فصلی'],
        'cost'   => ['bg' => '#fdf0e3', 'fg' => '#d97706', 'label' => 'هزینهٔ ویژه'],
    ];

    if ($balance > 0)      { $balColor = '#dc2626'; $balBg = '#fdeded'; $balState = 'بدهکار'; }
    elseif ($balance < 0)  { $balColor = '#16a34a'; $balBg = '#e9f7ef'; $balState = 'بستانکار'; }
    else                   { $balColor = '#71717a'; $balBg = '#f4f4f5'; $balState = 'تسویه'; }
@endphp
<div>
    <x-app-header title="صورت‌حساب واحد {{ Fmt::fa($unit->number) }}" :back="route('units.show', $unit)" />

    <div class="flex flex-col gap-3.5 px-4 pt-4">

        {{-- Date filter --}}
        <div class="flex flex-col gap-3 rounded-[16px] border border-[#ececef] bg-white p-4">
            <div class="flex gap-2.5">
                <div class="flex-1"><x-jalali-date-input wire:model.live="from" label="از تاریخ" /></div>
                <div class="flex-1"><x-jalali-date-input wire:model.live="to" label="تا تاریخ" /></div>
            </div>
            <div class="flex gap-2">
                <button wire:click="setRange('year')" type="button" class="flex-1 rounded-[10px] bg-[#eef0fb] py-2 text-[12px] font-bold text-[#5b5bd6]">از ابتدای امسال</button>
                <button wire:click="setRange('all')" type="button" class="flex-1 rounded-[10px] bg-[#f4f4f5] py-2 text-[12px] font-bold text-[#71717a]">همهٔ دوره‌ها</button>
            </div>
        </div>

        {{-- Exportable statement --}}
        <div id="unit-statement" class="flex flex-col gap-3.5 bg-[#f6f6f8] p-0.5">

            {{-- Title strip --}}
            <div class="rounded-[16px] border border-[#ececef] bg-white px-4 py-3.5">
                <div class="flex items-baseline justify-between gap-2">
                    <div class="text-[14px] font-extrabold text-[#18181b]">صورت‌حساب واحد {{ Fmt::fa($unit->number) }}</div>
                    <span class="whitespace-nowrap text-[11px] font-bold text-[#5b5bd6]">مبالغ به {{ Fmt::currency() }}</span>
                </div>
                <div class="mt-1 text-[11.5px] text-[#71717a]">
                    {{ $unit->building->name }} ·
                    @if($from){{ Fmt::fa($from) }}@else از ابتدا @endif تا @if($to){{ Fmt::fa($to) }}@else کنون @endif
                </div>
            </div>

            {{-- Summary --}}
            <div class="flex flex-col gap-3 rounded-[16px] border border-[#ececef] bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="text-[12.5px] font-semibold text-[#3f3f46]">کل بدهی @if($opening)<span class="text-[#a1a1aa]">(با مانده قبل)</span>@endif</span>
                    <span class="text-[14px] font-extrabold tabular-nums text-[#18181b]">{{ Fmt::money($totalDebit) }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-[12.5px] font-semibold text-[#3f3f46]">کل پرداختی</span>
                    <span class="text-[14px] font-extrabold tabular-nums text-[#16a34a]">{{ Fmt::money($totalPaid) }}</span>
                </div>
                <div class="flex items-end justify-between border-t border-[#f4f4f5] pt-3">
                    <div>
                        <div class="text-[12px] text-[#71717a]">مانده حساب</div>
                        <div class="mt-0.5 text-[22px] font-extrabold tracking-tight tabular-nums" style="color:{{ $balColor }}">{{ Fmt::money($balance) }} {{ Fmt::currency() }}</div>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" style="background:{{ $balBg }};color:{{ $balColor }}">{{ $balState }}</span>
                </div>
            </div>

            {{-- Table 1: debts --}}
            <div class="overflow-hidden rounded-[16px] border border-[#ececef] bg-white">
                <div class="flex items-center justify-between border-b border-[#f4f4f5] px-[15px] py-[13px]">
                    <div class="flex items-center gap-2 text-[14px] font-bold text-[#18181b]"><span class="h-[15px] w-[4px] rounded-full bg-[#dc2626]"></span>بدهی‌ها</div>
                    <span class="text-[11px] text-[#a1a1aa]">{{ Fmt::fa(count($rows)) }} ردیف</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-[12px]" style="min-width:360px">
                        <thead>
                            <tr class="bg-[#fafafa] text-[#71717a]">
                                <th class="whitespace-nowrap border-b border-[#ececef] px-3.5 py-2 text-right font-semibold" style="width:110px">تاریخ</th>
                                <th class="border-b border-[#ececef] px-3.5 py-2 text-right font-semibold">شرح</th>
                                <th class="whitespace-nowrap border-b border-[#ececef] px-3.5 py-2 text-left font-semibold">مبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $r)
                                @php $c = $chip[$r['kind']]; @endphp
                                <tr @if($r['kind']==='carry') style="background:#fffbf2" @endif>
                                    <td class="whitespace-nowrap border-b border-[#f4f4f5] px-3.5 py-2.5 text-[11.5px] font-medium text-[#71717a]">{{ Fmt::fa($r['date']) }}</td>
                                    <td class="border-b border-[#f4f4f5] px-3.5 py-2.5 font-medium text-[#18181b]">
                                        <div class="leading-5">{{ $r['title'] }}</div>
                                        <span class="mt-1 inline-block rounded-full px-2 py-[2px] text-[9.5px] font-bold" style="background:{{ $c['bg'] }};color:{{ $c['fg'] }}">{{ $c['label'] }}</span>
                                    </td>
                                    <td class="whitespace-nowrap border-b border-[#f4f4f5] px-3.5 py-2.5 text-left font-bold tabular-nums {{ ($r['kind']==='carry' && $r['amount']<0) ? 'text-[#16a34a]' : 'text-[#18181b]' }}">
                                        {{ Fmt::money($r['amount']) }}@if($r['kind']==='carry' && $r['amount']<0) <span class="text-[9.5px] font-semibold">بستانکار</span>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-7 text-center text-[12px] text-[#a1a1aa]">بدهی‌ای در این بازه ثبت نشده است</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-[#fafafa]">
                                <td colspan="2" class="border-t-2 border-[#ececef] px-3.5 py-3 text-[12.5px] font-extrabold text-[#18181b]">جمع کل بدهی</td>
                                <td class="whitespace-nowrap border-t-2 border-[#ececef] px-3.5 py-3 text-left text-[13px] font-extrabold tabular-nums text-[#dc2626]">{{ Fmt::money($totalDebit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Table 2: payments (date + amount only) --}}
            <div class="overflow-hidden rounded-[16px] border border-[#ececef] bg-white">
                <div class="flex items-center justify-between border-b border-[#f4f4f5] px-[15px] py-[13px]">
                    <div class="flex items-center gap-2 text-[14px] font-bold text-[#18181b]"><span class="h-[15px] w-[4px] rounded-full bg-[#16a34a]"></span>پرداخت‌ها</div>
                    <span class="text-[11px] text-[#a1a1aa]">{{ Fmt::fa(count($payments)) }} ردیف</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-[12px]" style="min-width:260px">
                        <thead>
                            <tr class="bg-[#fafafa] text-[#71717a]">
                                <th class="whitespace-nowrap border-b border-[#ececef] px-3.5 py-2 text-right font-semibold" style="width:140px">تاریخ</th>
                                <th class="whitespace-nowrap border-b border-[#ececef] px-3.5 py-2 text-left font-semibold">مبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $p)
                                <tr>
                                    <td class="whitespace-nowrap border-b border-[#f4f4f5] px-3.5 py-2.5 text-[11.5px] font-medium text-[#71717a]">{{ Fmt::fa($p['date']) }}</td>
                                    <td class="whitespace-nowrap border-b border-[#f4f4f5] px-3.5 py-2.5 text-left font-bold tabular-nums text-[#16a34a]">{{ Fmt::money($p['amount']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="px-4 py-7 text-center text-[12px] text-[#a1a1aa]">پرداختی در این بازه ثبت نشده است</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-[#fafafa]">
                                <td class="border-t-2 border-[#ececef] px-3.5 py-3 text-[12.5px] font-extrabold text-[#18181b]">جمع کل پرداختی</td>
                                <td class="whitespace-nowrap border-t-2 border-[#ececef] px-3.5 py-3 text-left text-[13px] font-extrabold tabular-nums text-[#16a34a]">{{ Fmt::money($totalPaid) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- PDF export (server-rendered — correct Persian/RTL) --}}
        <a href="{{ route('units.statement.export.pdf', ['unit' => $unit, 'from' => $from, 'to' => $to]) }}" target="_blank"
           class="flex h-11 items-center justify-center gap-1.5 rounded-[12px] bg-[#5b5bd6] text-[14px] font-bold text-white">
            <span class="text-[15px]">⬇</span> دریافت صورت‌حساب (PDF)
        </a>
    </div>
</div>
