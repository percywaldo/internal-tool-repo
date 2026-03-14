<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceDownloadController extends Controller
{
    public function __invoke(Invoice $invoice): StreamedResponse
    {
        abort_unless(filled($invoice->file_path), 404);
        abort_unless(Storage::disk('local')->exists($invoice->file_path), 404);

        $downloadName = $invoice->file_original_name ?: basename($invoice->file_path);

        return Storage::disk('local')->download($invoice->file_path, $downloadName);
    }
}
