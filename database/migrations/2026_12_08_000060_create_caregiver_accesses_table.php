<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caregiver_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_member_id')->constrained()->cascadeOnDelete();
            // The caregiver, who is another registered user.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The owner who gave the access.
            $table->foreignId('granted_by_user_id')->constrained('users')->cascadeOnDelete();
            // view or edit
            $table->string('permission', 10)->default('view');
            $table->timestamps();

            $table->unique(['family_member_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caregiver_accesses');
    }
};
