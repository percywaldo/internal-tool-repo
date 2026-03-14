<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Models\Invoice;
use App\Services\InvoicePdfService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('project.client.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('project.name')
                    ->label('Project')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('expiry_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(fn ($record): string => ' ' . ($record->currency ?: 'EUR'))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'sent' => 'info',
                        'paid' => 'success',
                        'overdue' => 'danger',
                        'cancelled' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('file_original_name')
                    ->label('Document')
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'No file')
                    ->url(fn ($record): ?string => filled($record->file_path) ? route('invoices.download', $record) : null)
                    ->openUrlInNewTab()
                    ->color(fn ($record): string => filled($record->file_path) ? 'primary' : 'gray'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('project_id')
                    ->relationship('project', 'name')
                    ->label('Project'),
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'sent' => 'Sent',
                        'paid' => 'Paid',
                        'overdue' => 'Overdue',
                        'cancelled' => 'Cancelled',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('generatePdf')
                    ->label(fn (Invoice $record): string => filled($record->file_path) ? 'Regenerate PDF' : 'Generate PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color(function (Invoice $record): string {
                        $service = app(InvoicePdfService::class);

                        if ($service->getMissingRequiredData($record) !== []) {
                            return 'gray';
                        }

                        return filled($record->file_path) ? 'warning' : 'primary';
                    })
                    ->disabled(fn (Invoice $record): bool => app(InvoicePdfService::class)->getMissingRequiredData($record) !== [])
                    ->tooltip(function (Invoice $record): ?string {
                        $service = app(InvoicePdfService::class);

                        if ($service->getMissingRequiredData($record) === []) {
                            return null;
                        }

                        return 'Complete required issuer, client, and invoice data first.';
                    })
                    ->requiresConfirmation()
                    ->action(function (Invoice $record): void {
                        $service = app(InvoicePdfService::class);
                        $missingData = $service->getMissingRequiredData($record);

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
                            $service->generateAndStore($record);

                            Notification::make()
                                ->title('Invoice PDF generated')
                                ->body('The invoice PDF was generated and saved to the invoice document.')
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
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
