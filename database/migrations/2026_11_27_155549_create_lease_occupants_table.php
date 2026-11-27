<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lease_occupants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('relationship')->nullable();
            $table->string('identity_document_type')->nullable();
            $table->text('identity_document_number')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'lease_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_occupants');
    }
};
