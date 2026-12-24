<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reminder_id')->constrained()->cascadeOnDelete();
            // The day the dose was due.
            $table->date('log_date');
            // taken or missed
            $table->string('status', 10);
            $table->timestamp('logged_at')->nullable();
            $table->timestamps();

            // One answer per dose per day.
            $table->unique(['reminder_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dose_logs');
    }
};
