<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Services\InvoicePdfService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generatePdf')
                ->label(fn (): string => filled($this->record?->file_path) ? 'Regenerate PDF' : 'Generate PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color(function (): string {
                    $service = app(InvoicePdfService::class);

                    if ($service->getMissingRequiredData($this->record) !== []) {
                        return 'gray';
                    }

                    return filled($this->record?->file_path) ? 'warning' : 'primary';
                })
                ->disabled(fn (): bool => app(InvoicePdfService::class)->getMissingRequiredData($this->record) !== [])
                ->tooltip(function (): ?string {
                    $service = app(InvoicePdfService::class);

                    if ($service->getMissingRequiredData($this->record) === []) {
                        return null;
                    }

                    return 'Complete required issuer, client, and invoice data first.';
                })
                ->action(function (): void {
                    $service = app(InvoicePdfService::class);
                    // Persist any unsaved edits before generating the PDF.
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $this->record->refresh();

                    $missingData = $service->getMissingRequiredData($this->record);

                    if ($missingData !== []) {
                        Notification::make()
                            ->title('Cannot generate invoice PDF')
                            ->body($service->formatMissingDataMessage($missingData))
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    try {
                        $service->generateAndStore($this->record);

                        Notification::make()
                            ->title('Invoice PDF generated')
                            ->success()
                            ->send();
                    } catch (ValidationException) {
                        Notification::make()
                            ->title('Cannot generate invoice PDF')
                            ->body('Missing required data. Please review issuer, client, and invoice details.')
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
