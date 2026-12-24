<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This table is new in Sprint 4. An earlier version of this file failed halfway
        // on MySQL and left an empty table behind, so remove it first. Nothing is lost.
        Schema::dropIfExists('share_session_records');

        Schema::create('share_session_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('share_session_id')->constrained()->cascadeOnDelete();
            // document, visit, medication, measurement, or test
            $table->string('record_type', 20);
            $table->unsignedBigInteger('record_id');
            $table->timestamps();

            // A short name on purpose: MySQL allows at most 64 characters for an index name.
            $table->unique(['share_session_id', 'record_type', 'record_id'], 'ssr_session_type_record_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('share_session_records');
    }
};
