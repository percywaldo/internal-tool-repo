<?php

namespace App\Filament\Resources\Expenses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier.name')
                    ->label('Subcontractor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('invoice_number')
                    ->label('Invoice #')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('project.client.name')
                    ->label('Client')
                    ->searchable(),
                TextColumn::make('project.name')
                    ->label('Project')
                    ->searchable(),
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
            ->filters([
                SelectFilter::make('project_id')
                    ->relationship('project', 'name')
                    ->label('Project'),
                SelectFilter::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->label('Subcontractor'),
                SelectFilter::make('category')
                    ->options([
                        'design' => 'Design',
                        'development' => 'Development',
                        'marketing' => 'Marketing',
                        'other' => 'Other',
                    ]),
            ])
            ->defaultSort('invoice_date', 'desc')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
