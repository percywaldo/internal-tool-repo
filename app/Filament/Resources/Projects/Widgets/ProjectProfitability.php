<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Models\Project;
use Filament\Widgets\Widget;

class ProjectProfitability extends Widget
{
    protected string $view = 'filament.resources.projects.widgets.project-profitability';

    public ?Project $record = null;
}
