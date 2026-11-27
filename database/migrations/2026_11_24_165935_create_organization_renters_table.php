<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_renters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('email_normalized');
            $table->string('phone');
            $table->string('emergency_contact')->nullable();
            $table->enum('status', ['unlinked', 'linked', 'inactive'])->default('unlinked');
            $table->timestamps();

            $table->unique(['organization_id', 'email_normalized']);
            $table->unique(['organization_id', 'tenant_id']);
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_renters');
    }
};
