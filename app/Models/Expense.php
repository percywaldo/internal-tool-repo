<?php

namespace App\Models;

use App\Models\Concerns\LogsUserActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Expense extends Model
{
    use LogsUserActivity;

    protected $fillable = [
        'project_id',
        'supplier_id',
        'supplier_name',
        'invoice_number',
        'invoice_date',
        'amount',
        'currency',
        'category',
        'status',
        'file_path',
        'file_original_name',
        'notes',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    protected static function booted(): void
    {
        static::created(function (Expense $expense): void {
            static::logSystemEvent(
                'expense_created',
                "Expense {$expense->invoice_number} created.",
                'info',
                'expense',
                $expense->id,
            );
        });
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
            // Logging must never break expense operations.
        }
    }
}
