<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Plain nullable columns. The controllers check that the class exists.
        Schema::table('allergies', function (Blueprint $table) {
            $table->unsignedBigInteger('drug_class_id')->nullable()->index();
        });

        Schema::table('medications', function (Blueprint $table) {
            $table->unsignedBigInteger('drug_class_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('allergies', function (Blueprint $table) {
            $table->dropColumn('drug_class_id');
        });

        Schema::table('medications', function (Blueprint $table) {
            $table->dropColumn('drug_class_id');
        });
    }
};
