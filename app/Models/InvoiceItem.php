<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'description',
        'hours',
        'rate',
        'line_total',
    ];

    protected static function booted(): void
    {
        static::saving(function (InvoiceItem $item): void {
            $hours = (float) ($item->hours ?? 0);
            $rate = (float) ($item->rate ?? 0);

            $item->line_total = round($hours * $rate, 2);
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
