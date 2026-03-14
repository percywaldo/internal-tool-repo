<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Clients\ClientResource;
use App\Models\Client;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Livewire\Attributes\On;

class UnpaidTotalsByClientTable extends BaseWidget
{
    protected static ?string $heading = 'Issues Invoiced Unpaid';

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

    protected function applyMonthFilter($query)
    {
        if ($this->selectedYear === 'all') {
            return $query;
        }

        $query->whereYear('invoices.expiry_date', (int) $this->selectedYear);

        if ($this->selectedMonth !== 'all') {
            $query->whereMonth('invoices.expiry_date', (int) $this->selectedMonth);
        }

        return $query;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Client::query()
                    ->whereHas('invoices', fn ($query) => $this->applyMonthFilter($query)->whereNotIn('invoices.status', ['paid', 'cancelled']))
                    ->withSum(
                        ['invoices as unpaid_total' => fn ($query) => $this->applyMonthFilter($query)->whereNotIn('invoices.status', ['paid', 'cancelled'])],
                        'amount'
                    )
            )
            ->recordUrl(fn (Client $record): string => ClientResource::getUrl('edit', ['record' => $record]))
            ->defaultSort('name', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('Client')
                    ->searchable(),
                TextColumn::make('unpaid_total')
                    ->label('Issues invoiced unpaid')
                    ->state(fn (Client $record): float => (float) ($record->unpaid_total ?? 0))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->color(fn (float $state): string => $state > 0 ? 'warning' : 'gray'),
            ]);
    }
}
