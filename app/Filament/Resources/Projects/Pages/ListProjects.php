<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();
        $metric = request()->query('dashboard_metric');

        if ($metric === 'need_to_invoice') {
            $query->havingRaw('COALESCE(invoices_sum_amount, 0) < total_amount');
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
