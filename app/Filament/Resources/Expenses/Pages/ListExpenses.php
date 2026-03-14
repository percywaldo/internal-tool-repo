<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();
        $year = (string) request()->query('dashboard_year', 'all');
        $month = (string) request()->query('dashboard_month', 'all');

        if ($year !== 'all' && preg_match('/^\d{4}$/', $year)) {
            $query->whereYear('invoice_date', (int) $year);
        }

        if ($month !== 'all' && preg_match('/^\d{2}$/', $month)) {
            $query->whereMonth('invoice_date', (int) $month);
        }

        return $query;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
