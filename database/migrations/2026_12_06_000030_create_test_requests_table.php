<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('family_member_id')->constrained()->cascadeOnDelete();
            $table->string('test_name', 150);
            $table->date('ordered_date');
            $table->date('expected_date');
            // pending, received, or dismissed
            $table->string('status', 15)->default('pending');
            // The report, once it has been uploaded under Documents.
            $table->foreignId('medical_document_id')->nullable()->constrained()->nullOnDelete();
            $table->date('received_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_requests');
    }
};
