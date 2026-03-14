<?php

namespace App\Filament\Resources\Projects\RelationManagers;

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

class ExpensesRelationManager extends RelationManager
{
    protected static string $relationship = 'expenses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_person')
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->maxLength(255),
                    ])
                    ->required()
                    ->label('Subcontractor / vendor'),
                TextInput::make('invoice_number')
                    ->required()
                    ->maxLength(255),
                DatePicker::make('invoice_date')
                    ->required()
                    ->native(false),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Hidden::make('currency')
                    ->default('EUR')
                    ->dehydrateStateUsing(fn (): string => 'EUR'),
                Select::make('category')
                    ->options([
                        'design' => 'Design',
                        'development' => 'Development',
                        'marketing' => 'Marketing',
                        'other' => 'Other',
                    ])
                    ->default('other')
                    ->required(),
                Select::make('status')
                    ->label('Vendor payment status')
                    ->options([
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                    ])
                    ->default('pending')
                    ->required(),
                FileUpload::make('file_path')
                    ->label('Expense document')
                    ->disk('local')
                    ->directory('expenses')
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
                TextColumn::make('supplier.name')
                    ->label('Subcontractor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->sortable(),
                TextColumn::make('category')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('file_original_name')
                    ->label('Document')
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'No file')
                    ->url(fn ($record): ?string => filled($record->file_path) ? route('expenses.download', $record) : null)
                    ->openUrlInNewTab()
                    ->color(fn ($record): string => filled($record->file_path) ? 'primary' : 'gray'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn ($livewire) => $livewire->dispatch('project-invoices-updated')),
            ])
            ->recordActions([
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
