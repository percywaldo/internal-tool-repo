<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Support\AdminSections;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('User details')
                    ->schema([
                        TextInput::make('name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('role')
                            ->options([
                                'admin' => 'Admin',
                            ])
                            ->required()
                            ->default('admin')
                            ->native(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2),
                Section::make('Security')
                    ->schema([
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(10)
                            ->maxLength(255)
                            ->confirmed()
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable()
                            ->label('Password confirmation')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(false),
                    ])
                    ->columns(2),
                Section::make('Section access')
                    ->description('Choose which admin sections this user can access.')
                    ->schema([
                        CheckboxList::make('accessible_sections')
                            ->options(AdminSections::options())
                            ->default(User::defaultSections())
                            ->columns(2)
                            ->bulkToggleable(),
                    ]),
            ]);
    }
}
