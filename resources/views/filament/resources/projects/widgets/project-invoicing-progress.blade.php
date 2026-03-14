@php
    $total = (float) ($record?->total_amount ?? 0);
    $invoiced = (float) ($record?->invoices()->sum('amount') ?? 0);
    $remaining = $total - $invoiced;
    $progress = $total > 0 ? ($invoiced / $total) * 100 : 0;
    $barPercent = max(0, min(100, $progress));

    $isOver = $remaining < 0;
    $isDone = $remaining == 0.0;

    $barColor = $isOver ? '#ef4444' : ($isDone ? '#22c55e' : '#f59e0b');
    $stateLabel = $isOver ? 'Over-invoiced' : ($isDone ? 'Fully invoiced' : 'In progress');
    $stateBg = $isOver ? 'rgba(239,68,68,.15)' : ($isDone ? 'rgba(34,197,94,.15)' : 'rgba(245,158,11,.15)');
    $stateText = $isOver ? '#fca5a5' : ($isDone ? '#86efac' : '#fcd34d');
@endphp

<x-filament::section>
    <x-slot name="heading">
        Invoicing progress
    </x-slot>

    <div style="display:grid;gap:12px;border:1px solid rgba(148,163,184,.25);border-radius:12px;padding:14px;background:rgba(15,23,42,.35);">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <tbody>
                <tr>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);opacity:.85;">Total project amount</td>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);text-align:right;font-weight:600;">
                        {{ number_format($total, 2, '.', ',') }} EUR
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);opacity:.85;">Total invoiced</td>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);text-align:right;font-weight:600;">
                        {{ number_format($invoiced, 2, '.', ',') }} EUR
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);opacity:.85;">Remaining to invoice</td>
                    <td style="padding:8px 10px;border-bottom:1px solid rgba(148,163,184,.15);text-align:right;font-weight:600;">
                        {{ number_format($remaining, 2, '.', ',') }} EUR
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 10px;opacity:.85;">Invoicing state</td>
                    <td style="padding:8px 10px;text-align:right;">
                        <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:{{ $stateBg }};color:{{ $stateText }};font-weight:600;">
                            {{ $stateLabel }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="display:grid;gap:6px;">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;opacity:.8;">
                <span>Invoicing progress</span>
                <span>{{ number_format($progress, 2, '.', ',') }}% billed</span>
            </div>
            <div style="background:#1f2937;border-radius:999px;height:12px;overflow:hidden;">
                <div style="width:{{ $barPercent }}%;height:100%;background:{{ $barColor }};"></div>
            </div>
        </div>
    </div>
</x-filament::section>
