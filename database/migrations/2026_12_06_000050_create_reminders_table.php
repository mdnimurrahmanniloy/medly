<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_id')->constrained()->cascadeOnDelete();
            // Time of day, written as HH:MM (24 hours).
            $table->string('dose_time', 5);
            // The last day an alert was created, so each dose is announced once a day.
            $table->date('last_notified_on')->nullable();
            $table->timestamps();

            $table->unique(['medication_id', 'dose_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
