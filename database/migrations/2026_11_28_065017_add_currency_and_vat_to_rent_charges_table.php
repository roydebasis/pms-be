<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_charges', function (Blueprint $table): void {
            $table->char('currency', 3)->default('BDT')->after('amount_paid');
            $table->decimal('vat_rate', 5, 2)->default(0)->after('currency');
            $table->decimal('vat_amount', 12, 2)->default(0)->after('vat_rate');
        });
    }

    public function down(): void
    {
        Schema::table('rent_charges', function (Blueprint $table): void {
            $table->dropColumn(['currency', 'vat_rate', 'vat_amount']);
        });
    }
};
