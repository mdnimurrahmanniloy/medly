<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_documents', function (Blueprint $table) {
            // A fingerprint (SHA-256) of the file contents, used to spot the same file uploaded twice.
            $table->string('file_hash', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('medical_documents', function (Blueprint $table) {
            $table->dropColumn('file_hash');
        });
    }
};
