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

class OverdueInvoicesTable extends BaseWidget
{
    protected static ?string $heading = 'Overdue Invoices';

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

    protected function getOverdueQuery(): Builder
    {
        $query = Invoice::query()
            ->where(function ($query) {
                $query
                    ->where('status', 'overdue')
                    ->orWhereDate('expiry_date', '<', Carbon::today());
            })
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

    protected function getOverdueTotal(): float
    {
        return (float) $this->getOverdueQuery()->sum('amount');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getOverdueQuery())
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
                    ->date()
                    ->color('danger'),
                TextColumn::make('amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR'),
                TextColumn::make('status')
                    ->badge()
                    ->color('danger'),
            ])
            ->headerActions([
                Action::make('total_overdue')
                    ->label('Total: ' . number_format($this->getOverdueTotal(), 2) . ' EUR')
                    ->disabled(),
            ]);
    }
}
