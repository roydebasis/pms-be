<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Separate from password_reset_tokens (staff) since tenants are on their
// own guard/provider — see config/auth.php 'passwords.tenants'.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_password_reset_tokens');
    }
};
