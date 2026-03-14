<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Services\InvoicePdfService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    public bool $shouldGeneratePdfAfterCreate = false;

    public function createAndGeneratePdf(): void
    {
        $this->shouldGeneratePdfAfterCreate = true;
        $this->create();
    }

    protected function afterCreate(): void
    {
        if (! $this->shouldGeneratePdfAfterCreate || ! $this->record) {
            return;
        }

        $service = app(InvoicePdfService::class);

        try {
            $service->generateAndStore($this->record->fresh());

            Notification::make()
                ->title('Invoice created and PDF generated')
                ->success()
                ->send();
        } catch (ValidationException) {
            Notification::make()
                ->title('Invoice created, but PDF was not generated')
                ->body('Missing required issuer/client/invoice data. Open the invoice and complete missing fields.')
                ->warning()
                ->persistent()
                ->send();
        }
    }

    protected function getFormActions(): array
    {
        $actions = [
            $this->getCreateFormAction(),
            Action::make('createAndGeneratePdf')
                ->label('Create & generate PDF')
                ->submit('createAndGeneratePdf')
                ->color('warning')
                ->icon('heroicon-o-document-arrow-down'),
        ];

        if ($this->canCreateAnother()) {
            $actions[] = $this->getCreateAnotherFormAction();
        }

        $actions[] = $this->getCancelFormAction();

        return $actions;
    }

    protected function getRedirectUrl(): string
    {
        if ($this->shouldGeneratePdfAfterCreate && $this->record) {
            return $this->getResource()::getUrl('edit', ['record' => $this->record]);
        }

        return $this->getResource()::getUrl('index');
    }
}
