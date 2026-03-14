@php
    $summary = $this->getSummary();
    $yearOptions = $this->getYearOptions();
    $monthOptions = $this->getMonthOptions();
    $monthLabel = $this->getSelectedMonthLabel();
    $selectedYear = $this->selectedYear;
    $selectedMonth = $this->selectedMonth;
    $encodedSelectedYear = urlencode((string) $selectedYear);
    $encodedSelectedMonth = urlencode((string) $selectedMonth);
    $invoicesIndexUrl = \App\Filament\Resources\Invoices\InvoiceResource::getUrl('index');
    $expensesIndexUrl = \App\Filament\Resources\Expenses\ExpenseResource::getUrl('index');
    $projectsIndexUrl = \App\Filament\Resources\Projects\ProjectResource::getUrl('index');
    $collectedInvoicesUrl = "{$invoicesIndexUrl}?dashboard_metric=collected&dashboard_year={$encodedSelectedYear}&dashboard_month={$encodedSelectedMonth}";
    $issuedInvoicesUrl = "{$invoicesIndexUrl}?dashboard_metric=issued&dashboard_year={$encodedSelectedYear}&dashboard_month={$encodedSelectedMonth}";
    $overdueInvoicesUrl = "{$invoicesIndexUrl}?dashboard_metric=overdue&dashboard_year={$encodedSelectedYear}&dashboard_month={$encodedSelectedMonth}";
    $expensesUrl = "{$expensesIndexUrl}?dashboard_year={$encodedSelectedYear}&dashboard_month={$encodedSelectedMonth}";
    $totalDue = (float) ($summary['total_due'] ?? 0);
    $collected = (float) ($summary['collected'] ?? 0);
    $difference = (float) ($summary['difference'] ?? 0);
    $unpaidAmounts = (float) ($summary['unpaid_amounts'] ?? max(0, $difference));
    $expenses = (float) ($summary['expenses'] ?? 0);
    $remainingToInvoice = (float) ($summary['remaining_to_invoice'] ?? 0);
    $balanceAfterExpenses = (float) ($summary['balance_after_expenses'] ?? 0);
    $projectedProfit = (float) ($summary['projected_profit'] ?? 0);
    $percentage = (float) ($summary['percentage'] ?? 0);
    $barPercent = max(0, min(100, $percentage));
@endphp

<x-filament-widgets::widget>
    <div style="display:flex;justify-content:flex-end;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <span style="opacity:.9;">Year</span>
            <select wire:model.live="selectedYear" style="background:#0f172a;border:1px solid rgba(148,163,184,.35);border-radius:8px;padding:8px 12px;min-width:110px;font-weight:600;">
                @foreach($yearOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
            <span style="opacity:.9;">Month</span>
            <select wire:model.live="selectedMonth" @disabled($selectedYear === 'all') style="background:#0f172a;border:1px solid rgba(148,163,184,.35);border-radius:8px;padding:8px 12px;min-width:140px;font-weight:600;{{ $selectedYear === 'all' ? 'opacity:.6;cursor:not-allowed;' : '' }}">
                @foreach($monthOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <x-filament::section>
        <x-slot name="heading">
            General overview
        </x-slot>

        <div style="display:grid;gap:14px;">
            <div style="font-size:13px;opacity:.85;">
                Filter by year/month for this dashboard block and related tables.
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
                <a href="{{ $issuedInvoicesUrl }}" style="display:block;padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:rgba(15,23,42,.35);text-decoration:none;color:inherit;">
                    <div style="font-size:12px;opacity:.8;">Total invoices sum issued in {{ $monthLabel }}</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;">{{ number_format($totalDue, 2, '.', ',') }} EUR</div>
                </a>
                <a href="{{ $collectedInvoicesUrl }}" style="display:block;padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:rgba(15,23,42,.35);text-decoration:none;color:inherit;">
                    <div style="font-size:12px;opacity:.8;">Collected</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;color:#22c55e;">{{ number_format($collected, 2, '.', ',') }} EUR</div>
                </a>
                <a href="{{ $overdueInvoicesUrl }}" style="display:block;padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:rgba(15,23,42,.35);text-decoration:none;color:inherit;">
                    <div style="font-size:12px;opacity:.8;">Overdue amount</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;color:#f59e0b;">{{ number_format($unpaidAmounts, 2, '.', ',') }} EUR</div>
                </a>
                <a href="{{ $expensesUrl }}" style="display:block;padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:rgba(127,29,29,.25);text-decoration:none;color:inherit;">
                    <div style="font-size:12px;opacity:.8;">Expenses</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;color:#f87171;">{{ number_format($expenses, 2, '.', ',') }} EUR</div>
                    <div style="margin-top:4px;font-size:12px;opacity:.75;color:{{ $balanceAfterExpenses >= 0 ? '#86efac' : '#fca5a5' }};">
                        Balance after expenses: {{ number_format($balanceAfterExpenses, 2, '.', ',') }} EUR
                    </div>
                </a>
                <a href="{{ $projectsIndexUrl }}?dashboard_metric=need_to_invoice" style="display:block;padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:rgba(59,130,246,.12);text-decoration:none;color:inherit;">
                    <div style="font-size:12px;opacity:.8;">Remaining to invoice</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;color:{{ $remainingToInvoice < 0 ? '#fca5a5' : '#93c5fd' }};">
                        {{ number_format($remainingToInvoice, 2, '.', ',') }} EUR
                    </div>
                </a>
                <div style="padding:10px;border:1px solid rgba(148,163,184,.25);border-radius:10px;background:{{ $projectedProfit >= 0 ? 'rgba(21,128,61,.25)' : 'rgba(127,29,29,.25)' }};">
                    <div style="font-size:12px;opacity:.8;">Projected profit</div>
                    <div style="margin-top:4px;font-size:16px;font-weight:700;color:{{ $projectedProfit >= 0 ? '#86efac' : '#fca5a5' }};">
                        {{ number_format($projectedProfit, 2, '.', ',') }} EUR
                    </div>
                    <div style="margin-top:4px;font-size:12px;opacity:.75;">
                        (Collected + overdue amount + remaining to invoice) - expenses
                    </div>
                    <div style="margin-top:2px;font-size:12px;opacity:.75;">
                        {{ number_format($collected, 2, '.', ',') }} + {{ number_format($unpaidAmounts, 2, '.', ',') }} + {{ number_format($remainingToInvoice, 2, '.', ',') }} - {{ number_format($expenses, 2, '.', ',') }}
                    </div>
                </div>
            </div>

            <div style="display:grid;gap:6px;">
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
                    <span style="opacity:.85;">Collected percentage</span>
                    <span style="font-weight:700;">{{ number_format($percentage, 2, '.', ',') }}%</span>
                </div>
                <div style="height:14px;border-radius:999px;background:#1f2937;overflow:hidden;">
                    <div style="width:{{ $barPercent }}%;height:100%;background:linear-gradient(90deg,#22c55e 0%, #16a34a 100%);"></div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
