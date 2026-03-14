<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Models\Project;
use Filament\Widgets\Widget;

class ProjectInvoicingProgress extends Widget
{
    protected string $view = 'filament.resources.projects.widgets.project-invoicing-progress';

    public ?Project $record = null;
}
