<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenants are deliberately NOT in the users table and carry no
 * organization_id. A tenant is a renter with a lease, not staff who
 * belongs to an org — one tenant can have leases with several different
 * organizations (each Lease still carries its own organization_id via
 * BelongsToOrganization). This is a separate Authenticatable model on
 * its own 'tenant' guard (see config/auth.php), not another role on User.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
