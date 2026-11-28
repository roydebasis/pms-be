<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('refund_trans_id', 30)->unique();
            $table->string('refund_ref_id', 50)->nullable()->unique();
            $table->decimal('amount', 12, 2);
            $table->string('remarks');
            $table->string('status', 20)->default('pending');
            $table->string('requested_by_type', 20)->nullable();
            $table->unsignedBigInteger('requested_by_id')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
    }
};
