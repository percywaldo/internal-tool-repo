<?php

namespace App\Filament\Resources\Clients\Pages;

use App\Filament\Resources\Clients\ClientResource;
use App\Imports\ClientsImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ListClients extends ListRecords
{
    protected static string $resource = ClientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importClients')
                ->label('Import Clients')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Import clients from spreadsheet')
                ->modalSubmitActionLabel('Import')
                ->form([
                    FileUpload::make('file')
                        ->label('Spreadsheet file')
                        ->disk('local')
                        ->directory('imports/clients')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->required(),
                    Placeholder::make('template')
                        ->label('Sample template')
                        ->content(new HtmlString(
                            '<a href="' . url('/templates/clients-import-template.csv') . '" target="_blank" rel="noopener noreferrer" style="text-decoration:underline;">Download sample CSV template</a>'
                        )),
                ])
                ->action(function (array $data): void {
                    $filePath = $data['file'] ?? null;

                    if (! is_string($filePath) || $filePath === '') {
                        Notification::make()
                            ->title('Import failed')
                            ->body('Please upload a CSV or XLSX file.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $import = new ClientsImport();

                    try {
                        Excel::import($import, $filePath, 'local');

                        $errorPreview = $import->errors === []
                            ? ''
                            : "\n\nSkipped rows:\n- " . implode("\n- ", array_slice($import->errors, 0, 10));

                        if (count($import->errors) > 10) {
                            $remaining = count($import->errors) - 10;
                            $errorPreview .= "\n- ...and {$remaining} more";
                        }

                        Notification::make()
                            ->title('Clients import completed')
                            ->body(
                                "Clients imported successfully: {$import->importedCount}\nRows skipped due to errors: {$import->skippedCount}{$errorPreview}"
                            )
                            ->success()
                            ->persistent()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title('Import failed')
                            ->body('The file could not be imported. Supported name columns: client_name/name/anme/project. Service type must match one of the hardcoded dropdown values.')
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}
