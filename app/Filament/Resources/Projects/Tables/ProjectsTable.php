<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Models\Project;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status_badge')
                    ->state(fn ($record): string => $record->status)
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Active',
                        'on_hold' => 'On hold',
                        'completed' => 'Finished',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'on_hold' => 'warning',
                        'completed' => 'info',
                        default => 'gray',
                    }),
                SelectColumn::make('status')
                    ->label('Update status')
                    ->options([
                        'active' => 'Active',
                        'on_hold' => 'On hold',
                        'completed' => 'Finished',
                    ])
                    ->selectablePlaceholder(false),
                TextColumn::make('total_amount')
                    ->label('Project total')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->sortable(),
                TextColumn::make('invoiced_amount')
                    ->label('Invoiced')
                    ->state(fn (Project $record): float => (float) ($record->invoices_sum_amount ?? 0))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR'),
                TextColumn::make('remaining_amount')
                    ->label('Remaining')
                    ->state(fn (Project $record): float => (float) $record->total_amount - (float) ($record->invoices_sum_amount ?? 0))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->color(fn (float $state): string => $state < 0 ? 'danger' : ($state == 0.0 ? 'success' : 'warning')),
                TextColumn::make('invoicing_state')
                    ->label('Invoicing state')
                    ->state(fn (Project $record): string => match (true) {
                        ((float) $record->total_amount - (float) ($record->invoices_sum_amount ?? 0)) < 0 => 'Over-invoiced',
                        ((float) $record->total_amount - (float) ($record->invoices_sum_amount ?? 0)) == 0.0 => 'Fully invoiced',
                        default => 'In progress',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Fully invoiced' => 'success',
                        'Over-invoiced' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('client_id')
                    ->relationship('client', 'name')
                    ->label('Client'),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'on_hold' => 'On hold',
                        'completed' => 'Finished',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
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
