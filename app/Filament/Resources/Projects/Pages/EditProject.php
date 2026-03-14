<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\Widgets\ProjectInvoicingProgress;
use App\Filament\Resources\Projects\Widgets\ProjectProfitability;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    #[On('project-invoices-updated')]
    public function refreshInvoicingSummary(): void
    {
        $this->record->refresh();
    }

    protected function getFooterWidgets(): array
    {
        return [
            ProjectInvoicingProgress::class,
            ProjectProfitability::class,
        ];
    }

    public function getFooterWidgetsColumns(): int | array
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
