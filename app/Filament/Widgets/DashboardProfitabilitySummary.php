<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\Invoice;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class DashboardProfitabilitySummary extends Widget
{
    protected string $view = 'filament.widgets.dashboard-profitability-summary';

    protected int | string | array $columnSpan = 'full';

    public string $selectedYear = 'all';

    public string $selectedMonth = 'all';

    public function mount(): void
    {
        $this->selectedYear = (string) session('dashboard_selected_year', 'all');
        $this->selectedMonth = (string) session('dashboard_selected_month', 'all');
    }

    #[On('dashboard-date-filter-changed')]
    public function refreshSummary(?string $selectedYear = null, ?string $selectedMonth = null): void
    {
        $this->selectedYear = $selectedYear ?: (string) session('dashboard_selected_year', 'all');
        $this->selectedMonth = $selectedMonth ?: (string) session('dashboard_selected_month', 'all');
    }

    public function getSummary(): array
    {
        $issuedInvoices = Invoice::query()
            ->whereNotIn('status', ['draft', 'cancelled']);

        $allExpenses = Expense::query();
        $paidInvoices = Invoice::query()->where('status', 'paid');
        $paidExpenses = Expense::query()->where('status', 'paid');

        if ($this->selectedYear !== 'all') {
            $year = (int) $this->selectedYear;

            $issuedInvoices->whereYear('expiry_date', $year);
            $allExpenses->whereYear('invoice_date', $year);
            $paidInvoices->whereYear('expiry_date', $year);
            $paidExpenses->whereYear('invoice_date', $year);

            if ($this->selectedMonth !== 'all') {
                $month = (int) $this->selectedMonth;
                $issuedInvoices->whereMonth('expiry_date', $month);
                $allExpenses->whereMonth('invoice_date', $month);
                $paidInvoices->whereMonth('expiry_date', $month);
                $paidExpenses->whereMonth('invoice_date', $month);
            }
        }

        $income = (float) $issuedInvoices->sum('amount');
        $expenses = (float) $allExpenses->sum('amount');
        $profit = $income - $expenses;
        $margin = $income > 0 ? ($profit / $income) * 100 : 0;
        $expenseLoad = $income > 0 ? min(100, max(0, ($expenses / $income) * 100)) : 0;

        $cashIncome = (float) $paidInvoices->sum('amount');
        $cashExpenses = (float) $paidExpenses->sum('amount');
        $cashProfit = $cashIncome - $cashExpenses;

        return [
            'income' => $income,
            'expenses' => $expenses,
            'profit' => $profit,
            'margin' => $margin,
            'expense_load' => $expenseLoad,
            'cash_income' => $cashIncome,
            'cash_expenses' => $cashExpenses,
            'cash_profit' => $cashProfit,
        ];
    }
}
