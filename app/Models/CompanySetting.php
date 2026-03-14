<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_legal_name',
        'registration_number',
        'vat_number',
        'logo_path',
        'street_address',
        'city',
        'postal_code',
        'country',
        'bank_name',
        'iban',
        'swift_bic',
        'payment_terms',
        'billing_email',
        'phone_number',
        'website',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (CompanySetting $setting): void {
            if (! $setting->is_active) {
                return;
            }

            static::query()
                ->whereKeyNot($setting->id)
                ->update(['is_active' => false]);
        });
    }

    public static function getActiveProfile(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();
    }
}
