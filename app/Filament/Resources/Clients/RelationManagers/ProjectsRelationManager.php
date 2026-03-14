<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'projects';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('code')
                    ->maxLength(255),
                Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'on_hold' => 'On hold',
                        'completed' => 'Finished',
                    ])
                    ->default('active')
                    ->required(),
                TextInput::make('total_amount')
                    ->label('Total project amount')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
                FileUpload::make('contract_documents')
                    ->label('Contract documents')
                    ->disk('local')
                    ->directory('contracts')
                    ->multiple()
                    ->reorderable()
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ])
                    ->maxSize(10240)
                    ->storeFileNamesIn('contract_document_original_names')
                    ->helperText('Accepted formats: PDF, DOC, DOCX (max 10 MB each).')
                    ->downloadable()
                    ->openable(),
                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('invoices', 'amount'))
            ->recordUrl(fn (Project $record): string => ProjectResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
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
                TextColumn::make('total_amount')
                    ->label('Project total')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->sortable(),
                TextColumn::make('invoiced_amount')
                    ->label('Invoiced Amount')
                    ->state(fn (Project $record): float => (float) ($record->invoices_sum_amount ?? 0))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR'),
                TextColumn::make('receivables')
                    ->label('Receivables')
                    ->state(fn (Project $record): float => (float) $record->total_amount - (float) ($record->invoices_sum_amount ?? 0))
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' EUR')
                    ->color(fn (float $state): string => $state < 0 ? 'danger' : ($state == 0.0 ? 'success' : 'warning')),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Project $record): string => ProjectResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
