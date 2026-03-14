<?php

namespace App\Filament\Resources\Expenses\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('project_id')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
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
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
