<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_charges', function (Blueprint $table) {
            $table->string('invoice_delivery_status', 30)->default('not_sent')->after('status');
            $table->unsignedTinyInteger('invoice_delivery_attempts')->default(0)->after('invoice_delivery_status');
            $table->timestamp('invoice_delivery_failed_at')->nullable()->after('invoice_delivery_attempts');
            $table->string('invoice_pdf_path')->nullable()->after('invoice_delivery_failed_at');
        });
    }

    public function down(): void
    {
        Schema::table('rent_charges', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_delivery_status', 'invoice_delivery_attempts',
                'invoice_delivery_failed_at', 'invoice_pdf_path',
            ]);
        });
    }
};
