<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectContractDownloadController extends Controller
{
    public function __invoke(Project $project): StreamedResponse
    {
        abort_unless(filled($project->contract_document_path), 404);
        abort_unless(Storage::disk('local')->exists($project->contract_document_path), 404);

        $downloadName = $project->contract_document_original_name ?: basename($project->contract_document_path);

        return Storage::disk('local')->download($project->contract_document_path, $downloadName);
    }
}
