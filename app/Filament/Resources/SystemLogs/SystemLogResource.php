<?php

namespace App\Filament\Resources\SystemLogs;

use App\Filament\Resources\SystemLogs\Pages\ListSystemLogs;
use App\Filament\Resources\SystemLogs\Tables\SystemLogsTable;
use App\Models\SystemLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;

class SystemLogResource extends Resource
{
    protected static ?string $model = SystemLog::class;

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-command-line';

    protected static ?string $navigationLabel = 'System Logs';

    protected static ?string $modelLabel = 'System Log';

    protected static ?string $pluralModelLabel = 'System Logs';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessSection('system_logs') ?? false;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function table(Table $table): Table
    {
        return SystemLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSystemLogs::route('/'),
        ];
    }
}
