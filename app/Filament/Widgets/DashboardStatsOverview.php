<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Clients\ClientResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Client;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStatsOverview extends StatsOverviewWidget
{
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $activeProjectsCount = Project::query()
            ->where('status', 'active')
            ->count();

        return [
            Stat::make('Total clients', (string) Client::query()->count())
                ->url(ClientResource::getUrl('index')),
            Stat::make('Active projects', (string) $activeProjectsCount)
                ->url(ProjectResource::getUrl('index')),
        ];
    }
}
