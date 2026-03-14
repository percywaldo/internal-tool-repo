<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseDownloadController extends Controller
{
    public function __invoke(Expense $expense): StreamedResponse
    {
        abort_unless(filled($expense->file_path), 404);
        abort_unless(Storage::disk('local')->exists($expense->file_path), 404);

        $downloadName = $expense->file_original_name ?: basename($expense->file_path);

        return Storage::disk('local')->download($expense->file_path, $downloadName);
    }
}
