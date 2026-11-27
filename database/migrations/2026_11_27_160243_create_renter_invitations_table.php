<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renter_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_renter_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('email_normalized');
            $table->string('invitation_token_hash')->unique();
            $table->string('invitation_type', 30)->default('new_renter');
            $table->string('status', 30)->default('pending');
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('invited_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_renter_id', 'email_normalized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renter_invitations');
    }
};
