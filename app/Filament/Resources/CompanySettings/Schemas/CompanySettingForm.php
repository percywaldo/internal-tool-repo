<?php

namespace App\Filament\Resources\CompanySettings\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompanySettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Company identity')
                    ->schema([
                        TextInput::make('company_legal_name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('registration_number')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('vat_number')
                            ->label('VAT number')
                            ->maxLength(255),
                        FileUpload::make('logo_path')
                            ->label('Company logo')
                            ->disk('local')
                            ->directory('company-settings/logos')
                            ->image()
                            ->imageEditor()
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->maxSize(2048),
                    ])
                    ->columns(2),

                Section::make('Address')
                    ->schema([
                        TextInput::make('street_address')
                            ->maxLength(255),
                        TextInput::make('city')
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->maxLength(255),
                        TextInput::make('country')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Financial details')
                    ->schema([
                        TextInput::make('bank_name')
                            ->maxLength(255),
                        TextInput::make('iban')
                            ->label('Bank account / IBAN')
                            ->maxLength(255),
                        TextInput::make('swift_bic')
                            ->label('SWIFT / BIC')
                            ->maxLength(255),
                        TextInput::make('payment_terms')
                            ->helperText('Optional default payment terms, e.g. 14 days.')
                            ->maxLength(255),
                    ])
                    ->columns(2),

                Section::make('Contact details')
                    ->schema([
                        TextInput::make('billing_email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone_number')
                            ->label('Phone number')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('website')
                            ->url()
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }
}
