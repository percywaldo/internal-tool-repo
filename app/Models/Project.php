<?php

namespace App\Models;

use App\Models\Concerns\LogsUserActivity;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use LogsUserActivity;

    protected $fillable = [
        'client_id',
        'name',
        'code',
        'description',
        'status',
        'total_amount',
        'contract_document_path',
        'contract_document_original_name',
        'contract_documents',
        'contract_document_original_names',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'contract_documents' => 'array',
            'contract_document_original_names' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function totalInvoicedAmount(): float
    {
        return (float) $this->invoices()->sum('amount');
    }

    public function remainingAmountToInvoice(): float
    {
        return (float) $this->total_amount - $this->totalInvoicedAmount();
    }

    public function totalExpensesAmount(): float
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function currentProfitAmount(): float
    {
        return $this->totalInvoicedAmount() - $this->totalExpensesAmount();
    }

    public function projectedIncomeAmount(): float
    {
        return (float) $this->invoices()
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->sum('amount');
    }

    public function projectedProfitAmount(): float
    {
        return $this->projectedIncomeAmount() - $this->totalExpensesAmount();
    }

    public function paidIncomeAmount(): float
    {
        return (float) $this->invoices()
            ->where('status', 'paid')
            ->sum('amount');
    }

    public function paidExpensesAmount(): float
    {
        return (float) $this->expenses()
            ->where('status', 'paid')
            ->sum('amount');
    }

    public function realizedProfitAmount(): float
    {
        return $this->paidIncomeAmount() - $this->paidExpensesAmount();
    }
}
