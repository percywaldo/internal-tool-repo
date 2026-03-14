<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class InvoicesDueTodayTable extends BaseWidget
{
    protected static ?string $heading = 'Invoices Due This Month';

    protected int | string | array $columnSpan = 'full';

    public string $selectedYear = 'all';

    public string $selectedMonth = 'all';

    public function mount(): void
    {
        $this->selectedYear = (string) session('dashboard_selected_year', 'all');
        $this->selectedMonth = (string) session('dashboard_selected_month', 'all');
    }

    #[On('dashboard-date-filter-changed')]
    public function setSelectedDateFilter(?string $selectedYear = null, ?string $selectedMonth = null): void
    {
        $this->selectedYear = $selectedYear ?: (string) session('dashboard_selected_year', 'all');
        $this->selectedMonth = $selectedMonth ?: (string) session('dashboard_selected_month', 'all');
        $this->resetTable();
    }

    protected function getDueThisMonthQuery(): Builder
    {
        $query = Invoice::query()
            ->whereNotIn('status', ['paid', 'cancelled']);

        if ($this->selectedYear === 'all') {
            return $query;
        }

        $query->whereYear('expiry_date', (int) $this->selectedYear);

        if ($this->selectedMonth !== 'all') {
            $query->whereMonth('expiry_date', (int) $this->selectedMonth);
        }

        return $query;
    }

    public function getHeading(): string
    {
        if ($this->selectedYear === 'all') {
            return 'Unpaid Invoices (All Months)';
        }

        if ($this->selectedMonth === 'all') {
            return "Unpaid Invoices ({$this->selectedYear})";
        }

        $label = Carbon::createFromDate((int) $this->selectedYear, (int) $this->selectedMonth, 1)->format('F Y');

        return "Invoices Due in {$label}";
    }

    protected function getDueThisMonthTotal(): float
    {
        return (float) $this->getDueThisMonthQuery()->sum('amount');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getDueThisMonthQuery())
            ->recordUrl(fn (Invoice $record): string => InvoiceResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('expiry_date', 'asc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable(),
                TextColumn::make('project.client.name')
                    ->label('Client'),
                TextColumn::make('project.name')
                    ->label('Project'),
                TextColumn::make('invoice_date')
                    ->date(),
                TextColumn::make('expiry_date')
                    ->date(),
                TextColumn::make('amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'sent' => 'info',
                        'paid' => 'success',
                        'overdue' => 'danger',
                        'cancelled' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->headerActions([
                Action::make('total_due_this_month')
                    ->label('Total: ' . number_format($this->getDueThisMonthTotal(), 2) . ' EUR')
                    ->disabled(),
            ]);
    }
}
