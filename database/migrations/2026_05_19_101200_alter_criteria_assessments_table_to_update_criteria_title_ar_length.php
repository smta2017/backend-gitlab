<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('criteria_assessments', function (Blueprint $table) {
            $table->string('criteria_title_ar', 512)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('criteria_assessments', function (Blueprint $table) {
            $table->string('criteria_title_ar', 255)->nullable()->change();
        });
    }
};
