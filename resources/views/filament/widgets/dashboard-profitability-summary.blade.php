@php
    $summary = $this->getSummary();
    $selectedYear = $this->selectedYear;
    $selectedMonth = $this->selectedMonth;
    $monthLabel = $selectedYear === 'all'
        ? 'all months'
        : ($selectedMonth === 'all'
            ? "all months in {$selectedYear}"
            : \Illuminate\Support\Carbon::createFromDate((int) $selectedYear, (int) $selectedMonth, 1)->format('F Y'));
@endphp

<x-filament::section>
    <x-slot name="heading">
        Grand summary
    </x-slot>

    <x-slot name="description">
        Profitability overview for {{ $monthLabel }}.
    </x-slot>

    <div style="display:grid;gap:12px;border:1px solid rgba(148,163,184,.25);border-radius:12px;padding:14px;background:rgba(15,23,42,.35);">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
            <a
                href="{{ \App\Filament\Resources\Invoices\InvoiceResource::getUrl('index') }}"
                style="padding:10px;border-radius:10px;background:rgba(34,197,94,.12);text-decoration:none;color:inherit;"
            >
                <div style="font-size:12px;opacity:.8;">Issued income</div>
                <div style="font-size:18px;font-weight:700;">{{ number_format($summary['income'], 2, '.', ',') }} EUR</div>
            </a>
            <a
                href="{{ \App\Filament\Resources\Expenses\ExpenseResource::getUrl('index') }}"
                style="padding:10px;border-radius:10px;background:rgba(239,68,68,.12);text-decoration:none;color:inherit;"
            >
                <div style="font-size:12px;opacity:.8;">Total expenses</div>
                <div style="font-size:18px;font-weight:700;">{{ number_format($summary['expenses'], 2, '.', ',') }} EUR</div>
            </a>
            <div style="padding:10px;border-radius:10px;background:{{ $summary['profit'] >= 0 ? 'rgba(34,197,94,.12)' : 'rgba(239,68,68,.12)' }};">
                <div style="font-size:12px;opacity:.8;">Net profit</div>
                <div style="font-size:18px;font-weight:700;color:{{ $summary['profit'] >= 0 ? '#86efac' : '#fca5a5' }};">
                    {{ number_format($summary['profit'], 2, '.', ',') }} EUR
                </div>
            </div>
            <div style="padding:10px;border-radius:10px;background:rgba(59,130,246,.12);">
                <div style="font-size:12px;opacity:.8;">Profit margin</div>
                <div style="font-size:18px;font-weight:700;">{{ number_format($summary['margin'], 2, '.', ',') }}%</div>
            </div>
        </div>

        <div style="display:grid;gap:6px;">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;opacity:.8;">
                <span>Expense load vs issued income</span>
                <span>{{ number_format($summary['expense_load'], 2, '.', ',') }}%</span>
            </div>
            <div style="background:#1f2937;border-radius:999px;height:12px;overflow:hidden;">
                <div style="width:{{ $summary['expense_load'] }}%;height:100%;background:#ef4444;"></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
            <div style="padding:10px;border-radius:10px;background:rgba(15,23,42,.45);border:1px solid rgba(148,163,184,.2);">
                <div style="font-size:12px;opacity:.8;">Realized profit (cash)</div>
                <div style="margin-top:6px;font-size:16px;font-weight:700;color:{{ $summary['cash_profit'] >= 0 ? '#86efac' : '#fca5a5' }};">
                    {{ number_format($summary['cash_profit'], 2, '.', ',') }} EUR
                </div>
                <div style="margin-top:6px;font-size:12px;opacity:.75;">
                    Paid invoices {{ number_format($summary['cash_income'], 2, '.', ',') }} EUR - paid expenses {{ number_format($summary['cash_expenses'], 2, '.', ',') }} EUR
                </div>
            </div>
            <div style="padding:10px;border-radius:10px;background:rgba(15,23,42,.45);border:1px solid rgba(148,163,184,.2);">
                <div style="font-size:12px;opacity:.8;">Formula used</div>
                <div style="margin-top:6px;font-size:13px;">
                    Net profit = issued invoices (sent, overdue, paid) - all expenses
                </div>
                <div style="margin-top:6px;font-size:13px;opacity:.8;">
                    Realized profit = paid invoices - paid expenses
                </div>
            </div>
        </div>
    </div>
</x-filament::section>
