<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_number')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Auto-generated if left empty'),
                DatePicker::make('invoice_date')
                    ->required()
                    ->native(false),
                DatePicker::make('expiry_date')
                    ->required()
                    ->native(false)
                    ->rule('after_or_equal:invoice_date'),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Hidden::make('currency')
                    ->default('EUR')
                    ->dehydrateStateUsing(fn (): string => 'EUR'),
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'sent' => 'Sent',
                        'paid' => 'Paid',
                        'overdue' => 'Overdue',
                        'cancelled' => 'Cancelled',
                    ])
                    ->default('draft')
                    ->required(),
                FileUpload::make('file_path')
                    ->label('Invoice document')
                    ->disk('local')
                    ->directory('invoices')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                    ])
                    ->maxSize(10240)
                    ->storeFileNamesIn('file_original_name')
                    ->helperText('Accepted formats: PDF, JPG, PNG (max 10 MB).')
                    ->downloadable()
                    ->openable(),
                Textarea::make('notes')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('invoice_number')
            ->columns([
                TextColumn::make('invoice_number')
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
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'No file'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn ($livewire) => $livewire->dispatch('project-invoices-updated')),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record): string => route('invoices.download', $record))
                    ->openUrlInNewTab()
                    ->visible(fn ($record): bool => filled($record->file_path)),
                EditAction::make()
                    ->after(fn ($livewire) => $livewire->dispatch('project-invoices-updated')),
                DeleteAction::make()
                    ->after(fn ($livewire) => $livewire->dispatch('project-invoices-updated')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn ($livewire) => $livewire->dispatch('project-invoices-updated')),
                ]),
            ]);
    }
}
