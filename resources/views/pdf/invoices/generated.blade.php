<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111827;
            margin: 0;
            padding: 28px;
            line-height: 1.45;
        }
        .header {
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 18px;
        }
        .title {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            margin: 0 0 6px;
        }
        .subtle {
            color: #4b5563;
        }
        .logo {
            max-width: 170px;
            max-height: 70px;
            display: block;
            margin-bottom: 10px;
        }
        .grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .grid td {
            vertical-align: top;
            width: 50%;
            padding: 0 12px 0 0;
        }
        .block-title {
            font-size: 11px;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 8px;
            font-weight: 700;
        }
        .card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px;
            min-height: 140px;
        }
        .row {
            margin-bottom: 4px;
        }
        .label {
            color: #6b7280;
        }
        .invoice-meta {
            margin-top: 8px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            width: 100%;
            border-collapse: collapse;
        }
        .invoice-meta td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        .invoice-meta tr:last-child td {
            border-bottom: none;
        }
        .items-table {
            margin-top: 14px;
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d1d5db;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
        }
        .items-table th {
            background: #f3f4f6;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #374151;
        }
        .items-table .num {
            text-align: right;
            white-space: nowrap;
        }
        .amount-box {
            margin-top: 18px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 14px;
            text-align: right;
        }
        .amount-label {
            color: #6b7280;
            font-size: 12px;
        }
        .amount-value {
            font-size: 26px;
            font-weight: 700;
            color: #111827;
        }
        .notes {
            margin-top: 16px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
    </style>
</head>
<body>
<div class="header">
    <h1 class="title">Invoice</h1>
    <div class="subtle">Invoice #{{ $invoice->invoice_number }}</div>
</div>

<table class="grid">
    <tr>
        <td>
            <div class="block-title">Issuer</div>
            <div class="card">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Company logo" class="logo">
                @endif
                <div class="row"><strong>{{ $issuer->company_legal_name }}</strong></div>
                <div class="row"><span class="label">Reg. no:</span> {{ $issuer->registration_number }}</div>
                @if (filled($issuer->vat_number))
                    <div class="row"><span class="label">VAT:</span> {{ $issuer->vat_number }}</div>
                @endif
                @if (filled($issuer->street_address))
                    <div class="row">{{ $issuer->street_address }}</div>
                @endif
                <div class="row">
                    {{ $issuer->city }} {{ $issuer->postal_code }}
                </div>
                <div class="row">{{ $issuer->country }}</div>
                @if (filled($issuer->bank_name))
                    <div class="row"><span class="label">Bank:</span> {{ $issuer->bank_name }}</div>
                @endif
                @if (filled($issuer->iban))
                    <div class="row"><span class="label">IBAN:</span> {{ $issuer->iban }}</div>
                @endif
                @if (filled($issuer->swift_bic))
                    <div class="row"><span class="label">SWIFT/BIC:</span> {{ $issuer->swift_bic }}</div>
                @endif
                @if (filled($issuer->billing_email))
                    <div class="row"><span class="label">Email:</span> {{ $issuer->billing_email }}</div>
                @endif
                @if (filled($issuer->phone_number))
                    <div class="row"><span class="label">Phone:</span> {{ $issuer->phone_number }}</div>
                @endif
                @if (filled($issuer->website))
                    <div class="row"><span class="label">Website:</span> {{ $issuer->website }}</div>
                @endif
            </div>
        </td>
        <td>
            <div class="block-title">Bill To</div>
            <div class="card">
                <div class="row"><strong>{{ $client->company_name ?: $client->name }}</strong></div>
                @if (filled($client->registration_number))
                    <div class="row"><span class="label">Reg. no:</span> {{ $client->registration_number }}</div>
                @endif
                @if (filled($client->vat_number))
                    <div class="row"><span class="label">VAT:</span> {{ $client->vat_number }}</div>
                @endif
                @if (filled($client->billing_address))
                    <div class="row">{{ $client->billing_address }}</div>
                @endif
                <div class="row">{{ $client->city }} {{ $client->postal_code }}</div>
                <div class="row">{{ $client->country }}</div>
                @if (filled($client->billing_email))
                    <div class="row"><span class="label">Email:</span> {{ $client->billing_email }}</div>
                @endif
                @if (filled($client->phone))
                    <div class="row"><span class="label">Phone:</span> {{ $client->phone }}</div>
                @endif
            </div>
        </td>
    </tr>
</table>

<table class="invoice-meta">
    <tr>
        <td><strong>Invoice date</strong><br>{{ $formattedInvoiceDate ?: '-' }}</td>
        <td><strong>Due date</strong><br>{{ $formattedDueDate ?: '-' }}</td>
    </tr>
    <tr>
        <td><strong>Project</strong><br>{{ $project?->name ?: '-' }}</td>
        <td><strong>Currency</strong><br>{{ $invoice->currency ?: 'EUR' }}</td>
    </tr>
</table>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 58%;">Items &amp; Details</th>
            <th style="width: 12%;">Hours</th>
            <th style="width: 15%;">Rate</th>
            <th style="width: 15%;">Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($items as $item)
            <tr>
                <td>{{ $item->description }}</td>
                <td class="num">{{ number_format((float) $item->hours, 2, '.', ',') }}</td>
                <td class="num">{{ number_format((float) $item->rate, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</td>
                <td class="num">{{ number_format((float) $item->line_total, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</td>
            </tr>
        @empty
            <tr>
                <td>{{ $project?->name ?: ('Invoice #' . $invoice->invoice_number) }}</td>
                <td class="num">-</td>
                <td class="num">-</td>
                <td class="num">{{ number_format((float) $invoiceAmount, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</td>
            </tr>
        @endforelse
        <tr>
            <td colspan="3" class="num"><strong>Subtotal</strong></td>
            <td class="num"><strong>{{ number_format((float) $subtotalAmount, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</strong></td>
        </tr>
        @if ($isVatEnabled)
            <tr>
                <td colspan="3" class="num"><strong>VAT ({{ number_format((float) $vatRate, 2, '.', ',') }}%)</strong></td>
                <td class="num"><strong>{{ number_format((float) $vatAmount, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</strong></td>
            </tr>
        @endif
        <tr>
            <td colspan="3" class="num"><strong>TOTAL{{ $isVatEnabled ? ' (incl. VAT)' : '' }}</strong></td>
            <td class="num"><strong>{{ number_format((float) $invoiceAmount, 2, '.', ',') }} {{ $invoice->currency ?: 'EUR' }}</strong></td>
        </tr>
    </tbody>
</table>

<div class="amount-box">
    <div class="amount-label">Total amount</div>
    <div class="amount-value">{{ $formattedAmount }} {{ $invoice->currency ?: 'EUR' }}</div>
</div>

@if (filled($invoice->notes))
    <div class="notes">
        <div class="block-title">Notes</div>
        <div>{{ $invoice->notes }}</div>
    </div>
@endif
</body>
</html>
