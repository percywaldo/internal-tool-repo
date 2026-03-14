<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoicePdfService
{
    /**
     * @return array<string, array<int, string>>
     */
    public function getMissingRequiredData(Invoice $invoice): array
    {
        $invoice->loadMissing(['project.client', 'items']);

        $issuer = CompanySetting::getActiveProfile();
        $client = $invoice->project?->client;

        $missing = [];

        if (! $issuer) {
            $missing['Issuer'][] = 'Company billing profile is missing. Create it in Company Settings.';
        } else {
            if (blank($issuer->company_legal_name)) {
                $missing['Issuer'][] = 'Company legal name is missing.';
            }

            if (blank($issuer->registration_number)) {
                $missing['Issuer'][] = 'Registration number is missing.';
            }
        }

        if (! $client || blank($client->company_name)) {
            $missing['Client'][] = 'Client company name is missing.';
        }

        if (blank($invoice->invoice_number)) {
            $missing['Invoice'][] = 'Invoice number is missing.';
        }

        if (blank($invoice->invoice_date)) {
            $missing['Invoice'][] = 'Invoice date is missing.';
        }

        if (blank($invoice->amount) && $invoice->items->isEmpty()) {
            $missing['Invoice'][] = 'Invoice amount is missing.';
        }

        return $missing;
    }

    /**
     * @param  array<string, array<int, string>>  $missingData
     */
    public function formatMissingDataMessage(array $missingData): string
    {
        return collect($missingData)
            ->filter(fn (array $items): bool => $items !== [])
            ->map(function (array $items, string $group): string {
                $lines = collect($items)
                    ->map(fn (string $item): string => "- {$item}")
                    ->implode("\n");

                return "{$group}:\n{$lines}";
            })
            ->implode("\n\n");
    }

    /**
     * @throws ValidationException
     */
    public function generateAndStore(Invoice $invoice): Invoice
    {
        $missingData = $this->getMissingRequiredData($invoice);

        if ($missingData !== []) {
            throw ValidationException::withMessages([
                'invoice_pdf' => [strip_tags($this->formatMissingDataMessage($missingData))],
            ]);
        }

        $invoice->loadMissing(['project.client', 'items']);

        $issuer = CompanySetting::getActiveProfile();
        $client = $invoice->project?->client;

        $originalName = Str::slug((string) $invoice->invoice_number) . '.pdf';
        $path = 'invoices/generated/' . $originalName;

        $logoDataUri = $this->getLogoDataUri($issuer);
        $items = $invoice->items;
        $vatRate = (float) ($invoice->vat_rate ?? 21);
        $isVatEnabled = (bool) $invoice->is_vat_enabled;
        $computedItemsSubtotal = (float) $items->sum(fn ($item): float => (float) $item->line_total);

        if ($items->isNotEmpty()) {
            $subtotalAmount = $computedItemsSubtotal;
            $vatAmount = $isVatEnabled ? round($subtotalAmount * ($vatRate / 100), 2) : 0.0;
            $invoiceAmount = round($subtotalAmount + $vatAmount, 2);
        } else {
            $invoiceAmount = (float) $invoice->amount;
            $subtotalAmount = $isVatEnabled && $vatRate > 0
                ? round($invoiceAmount / (1 + ($vatRate / 100)), 2)
                : $invoiceAmount;
            $vatAmount = $isVatEnabled ? round($invoiceAmount - $subtotalAmount, 2) : 0.0;
        }

        $amount = number_format($invoiceAmount, 2, '.', ' ');
        $formattedInvoiceDate = filled($invoice->invoice_date)
            ? Carbon::parse($invoice->invoice_date)->format('Y-m-d')
            : null;
        $formattedDueDate = filled($invoice->expiry_date)
            ? Carbon::parse($invoice->expiry_date)->format('Y-m-d')
            : null;

        $pdf = Pdf::loadView('pdf.invoices.generated', [
            'invoice' => $invoice,
            'issuer' => $issuer,
            'client' => $client,
            'project' => $invoice->project,
            'items' => $items,
            'logoDataUri' => $logoDataUri,
            'formattedAmount' => $amount,
            'invoiceAmount' => $invoiceAmount,
            'subtotalAmount' => $subtotalAmount,
            'vatAmount' => $vatAmount,
            'vatRate' => $vatRate,
            'isVatEnabled' => $isVatEnabled,
            'formattedInvoiceDate' => $formattedInvoiceDate,
            'formattedDueDate' => $formattedDueDate,
        ])->setPaper('a4');

        Storage::disk('local')->put($path, $pdf->output());

        $invoice->forceFill([
            'file_path' => $path,
            'file_original_name' => $originalName,
        ])->save();

        return $invoice;
    }

    private function getLogoDataUri(CompanySetting $issuer): ?string
    {
        if (blank($issuer->logo_path) || ! Storage::disk('local')->exists($issuer->logo_path)) {
            return null;
        }

        $content = Storage::disk('local')->get($issuer->logo_path);
        $extension = strtolower(pathinfo((string) $issuer->logo_path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($content);
    }
}
