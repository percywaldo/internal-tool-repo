<?php

namespace App\Filament\Resources\Suppliers\RelationManagers;

use Filament\Actions\BulkActionGroup;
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
        return $schema->components([
            Select::make('project_id')
                ->relationship('project', 'name')
                ->searchable()
                ->preload()
                ->required(),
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
            TextInput::make('status')
                ->maxLength(255),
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
                TextColumn::make('invoice_number')->label('Invoice #')->searchable(),
                TextColumn::make('project.name')->label('Project')->searchable(),
                TextColumn::make('invoice_date')->date()->sortable(),
                TextColumn::make('amount')->numeric(decimalPlaces: 2)->suffix(' EUR')->sortable(),
                TextColumn::make('category')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('file_original_name')
                    ->label('Document')
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'No file')
                    ->url(fn ($record): ?string => filled($record->file_path) ? route('expenses.download', $record) : null)
                    ->openUrlInNewTab()
                    ->color(fn ($record): string => filled($record->file_path) ? 'primary' : 'gray'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
