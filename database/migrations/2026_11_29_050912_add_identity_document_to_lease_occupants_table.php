<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the single optional identity-document slot for an occupant (F-32).
     */
    public function up(): void
    {
        Schema::table('lease_occupants', function (Blueprint $table): void {
            $table->string('identity_document_path')->nullable();
            $table->string('identity_document_original_name')->nullable();
            $table->string('identity_document_mime')->nullable();
            $table->unsignedInteger('identity_document_size')->nullable();
            $table->timestamp('identity_document_uploaded_at')->nullable();
        });
    }

    /**
     * Reverse the migration. Stored files are not deleted by the rollback.
     */
    public function down(): void
    {
        Schema::table('lease_occupants', function (Blueprint $table): void {
            $table->dropColumn([
                'identity_document_path',
                'identity_document_original_name',
                'identity_document_mime',
                'identity_document_size',
                'identity_document_uploaded_at',
            ]);
        });
    }
};
