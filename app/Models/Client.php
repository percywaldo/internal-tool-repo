<?php

namespace App\Models;

use App\Models\Concerns\LogsUserActivity;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use LogsUserActivity;

    protected $fillable = [
        'name',
        'client_type',
        'service_type',
        'company_name',
        'registration_number',
        'vat_number',
        'billing_address',
        'city',
        'postal_code',
        'country',
        'billing_email',
        'contact_person',
        'email',
        'phone',
        'notes',
        'status',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function invoices(): HasManyThrough
    {
        return $this->hasManyThrough(Invoice::class, Project::class);
    }
}
