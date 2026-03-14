@php
    $totalProjectSum = (float) ($record?->total_amount ?? 0);
    $totalExpenses = (float) ($record?->totalExpensesAmount() ?? 0);
    $invoicesPaid = (float) ($record?->paidIncomeAmount() ?? 0);
    $invoicesNotPaid = (float) ($record?->invoices()->whereNotIn('status', ['paid', 'cancelled'])->sum('amount') ?? 0);
    $remainingToInvoice = (float) ($record?->remainingAmountToInvoice() ?? 0);
    $projectedProfit = $totalProjectSum - $totalExpenses;
@endphp

<x-filament::section>
    <x-slot name="heading">
        Grand summary
    </x-slot>

    <div style="display:grid;gap:12px;border:1px solid rgba(148,163,184,.25);border-radius:12px;padding:14px;background:rgba(15,23,42,.35);">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
            <div style="padding:10px;border-radius:10px;background:rgba(34,197,94,.12);">
                <div style="font-size:12px;opacity:.8;">Total project sum</div>
                <div style="font-size:18px;font-weight:700;">{{ number_format($totalProjectSum, 2, '.', ',') }} EUR</div>
            </div>
            <div style="padding:10px;border-radius:10px;background:rgba(21,128,61,.25);">
                <div style="font-size:12px;opacity:.8;">Invoices sum paid</div>
                <div style="font-size:18px;font-weight:700;color:#86efac;">{{ number_format($invoicesPaid, 2, '.', ',') }} EUR</div>
            </div>
            <div style="padding:10px;border-radius:10px;background:rgba(180,83,9,.22);">
                <div style="font-size:12px;opacity:.8;">Invoices sum not paid</div>
                <div style="font-size:18px;font-weight:700;color:#fcd34d;">{{ number_format($invoicesNotPaid, 2, '.', ',') }} EUR</div>
            </div>
            <div style="padding:10px;border-radius:10px;background:rgba(59,130,246,.12);">
                <div style="font-size:12px;opacity:.8;">Remaining to invoice</div>
                <div style="font-size:18px;font-weight:700;color:{{ $remainingToInvoice < 0 ? '#fca5a5' : '#93c5fd' }};">
                    {{ number_format($remainingToInvoice, 2, '.', ',') }} EUR
                </div>
            </div>
            <div style="padding:10px;border-radius:10px;background:{{ $projectedProfit >= 0 ? 'rgba(34,197,94,.12)' : 'rgba(239,68,68,.12)' }};">
                <div style="font-size:12px;opacity:.8;">Projected profit</div>
                <div style="font-size:18px;font-weight:700;color:{{ $projectedProfit >= 0 ? '#86efac' : '#fca5a5' }};">
                    {{ number_format($projectedProfit, 2, '.', ',') }} EUR
                </div>
            </div>
        </div>

    </div>
</x-filament::section>
