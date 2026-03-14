<?php

namespace App\Models;

use App\Models\Concerns\LogsUserActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Invoice extends Model
{
    use LogsUserActivity;

    protected $fillable = [
        'project_id',
        'invoice_number',
        'invoice_date',
        'expiry_date',
        'amount',
        'currency',
        'is_vat_enabled',
        'vat_rate',
        'status',
        'file_path',
        'file_original_name',
        'notes',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    protected function casts(): array
    {
        return [
            'is_vat_enabled' => 'boolean',
            'vat_rate' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if (blank($invoice->invoice_number)) {
                $invoice->invoice_number = static::generateNextInvoiceNumber();
            }
        });

        static::saving(function (Invoice $invoice): void {
            if (
                filled($invoice->expiry_date) &&
                Carbon::parse($invoice->expiry_date)->lte(Carbon::today()) &&
                ! in_array($invoice->status, ['draft', 'paid'], true)
            ) {
                $invoice->status = 'overdue';
            }
        });

        static::created(function (Invoice $invoice): void {
            static::logSystemEvent(
                'invoice_created',
                "Invoice {$invoice->invoice_number} created.",
                'info',
                'invoice',
                $invoice->id,
            );
        });

        static::updated(function (Invoice $invoice): void {
            if ($invoice->wasChanged('status') && $invoice->status === 'paid') {
                static::logSystemEvent(
                    'invoice_marked_paid',
                    "Invoice {$invoice->invoice_number} marked as paid.",
                    'info',
                    'invoice',
                    $invoice->id,
                );
            }
        });
    }

    protected static function generateNextInvoiceNumber(): string
    {
        $maxSequence = static::query()
            ->where('invoice_number', 'like', 'INV-%')
            ->pluck('invoice_number')
            ->map(function (?string $number): ?int {
                if (! is_string($number)) {
                    return null;
                }

                if (! preg_match('/^INV-(\d+)$/', $number, $matches)) {
                    return null;
                }

                return (int) $matches[1];
            })
            ->filter()
            ->max() ?? 0;

        return 'INV-' . str_pad((string) ($maxSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    protected static function logSystemEvent(
        string $eventType,
        string $message,
        string $logLevel = 'info',
        ?string $entityType = null,
        ?int $entityId = null,
    ): void {
        try {
            if (! Schema::hasTable('system_logs')) {
                return;
            }

            SystemLog::query()->create([
                'event_type' => $eventType,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'message' => $message,
                'log_level' => $logLevel,
            ]);
        } catch (Throwable) {
            // Logging must never break invoice operations.
        }
    }
}
