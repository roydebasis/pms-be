<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('tran_id', 30)->unique();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rent_charge_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('method', 30);
            $table->string('channel', 30)->nullable();
            $table->string('payer_type', 20);
            $table->unsignedBigInteger('payer_id');
            $table->string('status', 20)->default('pending');
            $table->string('sessionkey', 50)->nullable();
            $table->string('val_id', 50)->nullable();
            $table->string('bank_tran_id', 80)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index('sessionkey');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_sessions');
    }
};
