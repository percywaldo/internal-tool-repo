<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Support\ClientServiceTypes;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General information')
                    ->schema([
                        Select::make('client_type')
                            ->label('Client type')
                            ->options([
                                'company' => 'Company',
                                'individual' => 'Individual',
                            ])
                            ->default('company')
                            ->required()
                            ->native(false),
                        Select::make('service_type')
                            ->label('Service type')
                            ->options(ClientServiceTypes::options())
                            ->native(false)
                            ->searchable(),
                        TextInput::make('name')
                            ->label('Client name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_person')
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(255),
                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Company billing information')
                    ->schema([
                        TextInput::make('company_name')
                            ->required(fn (Get $get): bool => $get('client_type') === 'company')
                            ->maxLength(255),
                        TextInput::make('registration_number')
                            ->maxLength(255),
                        TextInput::make('vat_number')
                            ->maxLength(255),
                        TextInput::make('billing_email')
                            ->label('Billing email')
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Billing address')
                    ->schema([
                        TextInput::make('billing_address')
                            ->label('Address')
                            ->maxLength(255),
                        TextInput::make('city')
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->maxLength(255),
                        TextInput::make('country')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Notes')
                    ->schema([
                        Textarea::make('notes')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
