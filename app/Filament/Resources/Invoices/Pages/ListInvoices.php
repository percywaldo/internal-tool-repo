<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();
        $metric = request()->query('dashboard_metric');
        $year = (string) request()->query('dashboard_year', 'all');
        $month = (string) request()->query('dashboard_month', 'all');

        if ($metric === 'collected') {
            $query->where('status', 'paid');
        } elseif ($metric === 'issued') {
            $query->whereNotIn('status', ['draft', 'cancelled']);
        } elseif ($metric === 'overdue') {
            $query->where('status', 'overdue');
        } elseif ($metric === 'unpaid') {
            $query->whereNotIn('status', ['paid', 'cancelled']);
        }

        if ($year !== 'all' && preg_match('/^\d{4}$/', $year)) {
            $query->whereYear('expiry_date', (int) $year);
        }

        if ($month !== 'all' && preg_match('/^\d{2}$/', $month)) {
            $query->whereMonth('expiry_date', (int) $month);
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
