<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('client_type')->default('company')->after('name');
            $table->string('company_name')->nullable()->after('client_type');
            $table->string('registration_number')->nullable()->after('company_name');
            $table->string('vat_number')->nullable()->after('registration_number');
            $table->string('billing_address')->nullable()->after('vat_number');
            $table->string('city')->nullable()->after('billing_address');
            $table->string('postal_code')->nullable()->after('city');
            $table->string('country')->nullable()->after('postal_code');
            $table->string('billing_email')->nullable()->after('country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'client_type',
                'company_name',
                'registration_number',
                'vat_number',
                'billing_address',
                'city',
                'postal_code',
                'country',
                'billing_email',
            ]);
        });
    }
};
