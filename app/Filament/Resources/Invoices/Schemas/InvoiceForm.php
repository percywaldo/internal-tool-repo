<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InvoiceForm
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
                TextInput::make('invoice_number')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->placeholder('Auto-generated if left empty')
                    ->helperText('Leave empty to auto-generate (e.g. INV-0001).'),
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
                    ->minValue(0)
                    ->helperText('Total amount. When items are used, this is auto-calculated (incl. VAT if enabled).'),
                Hidden::make('currency')
                    ->default('EUR')
                    ->dehydrateStateUsing(fn (): string => 'EUR'),
                Toggle::make('is_vat_enabled')
                    ->label('Include VAT')
                    ->default(false)
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $items = $get('items') ?? [];

                        if (! is_array($items) || $items === []) {
                            return;
                        }

                        $subtotal = collect($items)->sum(function ($item): float {
                            $hours = (float) ($item['hours'] ?? 0);
                            $rate = (float) ($item['rate'] ?? 0);

                            return round($hours * $rate, 2);
                        });

                        $vatRate = (float) ($get('vat_rate') ?? 21);
                        $vatAmount = ((bool) $get('is_vat_enabled')) ? round($subtotal * ($vatRate / 100), 2) : 0.0;
                        $set('amount', round($subtotal + $vatAmount, 2));
                    }),
                TextInput::make('vat_rate')
                    ->label('VAT rate (%)')
                    ->numeric()
                    ->default(21)
                    ->minValue(0)
                    ->maxValue(100)
                    ->required(fn (Get $get): bool => (bool) $get('is_vat_enabled'))
                    ->visible(fn (Get $get): bool => (bool) $get('is_vat_enabled'))
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $items = $get('items') ?? [];

                        if (! is_array($items) || $items === []) {
                            return;
                        }

                        $subtotal = collect($items)->sum(function ($item): float {
                            $hours = (float) ($item['hours'] ?? 0);
                            $rate = (float) ($item['rate'] ?? 0);

                            return round($hours * $rate, 2);
                        });

                        $vatRate = (float) ($get('vat_rate') ?? 0);
                        $vatAmount = ((bool) $get('is_vat_enabled')) ? round($subtotal * ($vatRate / 100), 2) : 0.0;
                        $set('amount', round($subtotal + $vatAmount, 2));
                    }),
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
                Repeater::make('items')
                    ->label('Services / line items')
                    ->relationship('items')
                    ->schema([
                        Textarea::make('description')
                            ->required()
                            ->rows(2)
                            ->columnSpan(2),
                        TextInput::make('hours')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $hours = (float) ($get('hours') ?? 0);
                                $rate = (float) ($get('rate') ?? 0);
                                $set('line_total', round($hours * $rate, 2));
                            }),
                        TextInput::make('rate')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $hours = (float) ($get('hours') ?? 0);
                                $rate = (float) ($get('rate') ?? 0);
                                $set('line_total', round($hours * $rate, 2));
                            }),
                        TextInput::make('line_total')
                            ->label('Amount')
                            ->numeric()
                            ->readOnly()
                            ->dehydrated()
                            ->default(0),
                    ])
                    ->columns(4)
                    ->defaultItems(1)
                    ->reorderable(false)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $items = $get('items') ?? [];

                        $total = collect($items)->sum(function ($item): float {
                            $hours = (float) ($item['hours'] ?? 0);
                            $rate = (float) ($item['rate'] ?? 0);

                            return round($hours * $rate, 2);
                        });

                        $vatRate = (float) ($get('vat_rate') ?? 21);
                        $vatAmount = ((bool) $get('is_vat_enabled')) ? round($total * ($vatRate / 100), 2) : 0.0;
                        $set('amount', round($total + $vatAmount, 2));
                    })
                    ->columnSpanFull()
                    ->helperText('Add each service row with description, hours, and rate. Total amount is auto-calculated, including VAT when enabled.'),
                Textarea::make('notes')
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
