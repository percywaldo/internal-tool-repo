<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Project;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class MonthlyCollectionProgressChart extends Widget
{
    protected string $view = 'filament.widgets.monthly-collection-progress';

    protected int | string | array $columnSpan = 'full';

    public string $selectedYear = 'all';

    public string $selectedMonth = 'all';

    public function mount(): void
    {
        $this->selectedYear = (string) session('dashboard_selected_year', 'all');
        $this->selectedMonth = (string) session('dashboard_selected_month', 'all');

        // Backward compatibility with old "YYYY-MM" session value.
        if (preg_match('/^\d{4}-\d{2}$/', $this->selectedMonth)) {
            [$legacyYear, $legacyMonth] = explode('-', $this->selectedMonth);
            $this->selectedYear = $this->selectedYear === 'all' ? $legacyYear : $this->selectedYear;
            $this->selectedMonth = $legacyMonth;
        }

        if ($this->selectedYear !== 'all' && ! preg_match('/^\d{4}$/', $this->selectedYear)) {
            $this->selectedYear = 'all';
        }

        if ($this->selectedMonth !== 'all' && ! preg_match('/^\d{2}$/', $this->selectedMonth)) {
            $this->selectedMonth = 'all';
        }

        session([
            'dashboard_selected_year' => $this->selectedYear,
            'dashboard_selected_month' => $this->selectedMonth,
        ]);
    }

    public function updatedSelectedYear(): void
    {
        if ($this->selectedYear === 'all') {
            $this->selectedMonth = 'all';
        }

        $this->storeAndDispatchFilters();
    }

    public function updatedSelectedMonth(): void
    {
        $this->storeAndDispatchFilters();
    }

    protected function storeAndDispatchFilters(): void
    {
        session([
            'dashboard_selected_year' => $this->selectedYear,
            'dashboard_selected_month' => $this->selectedMonth,
        ]);

        $this->dispatch(
            'dashboard-date-filter-changed',
            selectedYear: $this->selectedYear,
            selectedMonth: $this->selectedMonth,
        );
    }

    public function getSummary(): array
    {
        $invoicesQuery = Invoice::query()
            ->whereNotIn('status', ['draft', 'cancelled']);
        $expensesQuery = Expense::query();

        if ($this->selectedYear !== 'all') {
            $invoicesQuery
                ->whereYear('expiry_date', (int) $this->selectedYear);
            $expensesQuery
                ->whereYear('invoice_date', (int) $this->selectedYear);

            if ($this->selectedMonth !== 'all') {
                $invoicesQuery->whereMonth('expiry_date', (int) $this->selectedMonth);
                $expensesQuery->whereMonth('invoice_date', (int) $this->selectedMonth);
            }
        }

        $totalDue = (float) (clone $invoicesQuery)->sum('amount');
        $collected = (float) (clone $invoicesQuery)->where('status', 'paid')->sum('amount');
        $difference = $totalDue - $collected;
        $overdueAmounts = (float) (clone $invoicesQuery)->where('status', 'overdue')->sum('amount');
        $totalProjectSum = (float) Project::query()->sum('total_amount');
        $totalInvoicedAcrossProjects = (float) Invoice::query()->sum('amount');
        $remainingToInvoice = $totalProjectSum - $totalInvoicedAcrossProjects;
        $expenses = (float) (clone $expensesQuery)->sum('amount');
        $balanceAfterExpenses = $collected - $expenses;
        $projectedProfit = ($collected + $overdueAmounts + $remainingToInvoice) - $expenses;
        $percentage = $totalDue > 0 ? ($collected / $totalDue) * 100 : 0;

        return [
            'total_due' => $totalDue,
            'collected' => $collected,
            'difference' => $difference,
            'unpaid_amounts' => $overdueAmounts,
            'expenses' => $expenses,
            'balance_after_expenses' => $balanceAfterExpenses,
            'projected_profit' => $projectedProfit,
            'percentage' => $percentage,
            'remaining_to_invoice' => $remainingToInvoice,
        ];
    }

    public function getMonthOptions(): array
    {
        if ($this->selectedYear === 'all') {
            return ['all' => 'All'];
        }

        $options = ['all' => 'All'];
        $months = Invoice::query()
            ->whereNotNull('expiry_date')
            ->whereYear('expiry_date', (int) $this->selectedYear)
            ->selectRaw('MONTH(expiry_date) as month_number')
            ->distinct()
            ->orderBy('month_number')
            ->pluck('month_number')
            ->all();

        foreach ($months as $monthNumber) {
            $monthKey = str_pad((string) $monthNumber, 2, '0', STR_PAD_LEFT);
            $options[$monthKey] = Carbon::createFromDate((int) $this->selectedYear, (int) $monthKey, 1)->format('F');
        }

        return $options;
    }

    public function getYearOptions(): array
    {
        $years = Invoice::query()
            ->whereNotNull('expiry_date')
            ->selectRaw('YEAR(expiry_date) as invoice_year')
            ->distinct()
            ->orderByDesc('invoice_year')
            ->pluck('invoice_year')
            ->all();

        $options = ['all' => 'All'];

        foreach ($years as $year) {
            $options[(string) $year] = (string) $year;
        }

        return $options;
    }

    public function getSelectedMonthLabel(): string
    {
        if ($this->selectedYear === 'all') {
            return 'all months';
        }

        if ($this->selectedMonth === 'all') {
            return "all months in {$this->selectedYear}";
        }

        return Carbon::createFromDate((int) $this->selectedYear, (int) $this->selectedMonth, 1)->format('F Y');
    }
}
