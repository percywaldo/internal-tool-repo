<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DashboardStatsOverview;
use App\Filament\Widgets\InvoicesDueTodayTable;
use App\Filament\Widgets\MonthlyCollectionProgressChart;
use App\Filament\Widgets\OverdueInvoicesTable;
use App\Filament\Widgets\UnpaidTotalsByClientTable;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessSection('dashboard') ?? false;
    }

    /**
     * @return array<class-string>
     */
    public function getHeaderWidgets(): array
    {
        return [
            AccountWidget::class,
        ];
    }

    /**
     * @return array<class-string>
     */
    public function getWidgets(): array
    {
        return [
            DashboardStatsOverview::class,
            MonthlyCollectionProgressChart::class,
            InvoicesDueTodayTable::class,
            OverdueInvoicesTable::class,
            UnpaidTotalsByClientTable::class,
        ];
    }

    public function getColumns(): int | array
    {
        return 2;
    }
}
