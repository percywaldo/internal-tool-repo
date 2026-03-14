<?php

namespace App\Filament\Resources\UserLogs;

use App\Filament\Resources\UserLogs\Pages\ListUserLogs;
use App\Filament\Resources\UserLogs\Tables\UserLogsTable;
use App\Models\UserLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserLogResource extends Resource
{
    protected static ?string $model = UserLog::class;

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'User Logs';

    protected static ?string $modelLabel = 'User Log';

    protected static ?string $pluralModelLabel = 'User Logs';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessSection('user_logs') ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function table(Table $table): Table
    {
        return UserLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserLogs::route('/'),
        ];
    }
}
