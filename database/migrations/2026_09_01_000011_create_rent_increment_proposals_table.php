<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rent_increment_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->decimal('current_rent', 10, 2);
            $table->decimal('proposed_rent', 10, 2);
            $table->decimal('approved_rent', 10, 2)->nullable();
            $table->date('effective_from');
            $table->string('basis')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['lease_id', 'status']);
            // "Only one pending proposal per lease" is enforced in
            // ApplyDueRentIncrementsJob (checked before insert), not the DB —
            // partial/filtered unique indexes aren't portable across MySQL/Postgres.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rent_increment_proposals');
    }
};
