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
        Schema::create('criteria_level_assessments', function (Blueprint $table) {
            $table->id();
            $table->integer('criteria_id')->nullable();
            $table->integer('assessment_id')->nullable();
            $table->integer('level_id')->nullable();
            $table->integer('or_criteria_id')->nullable();
            $table->string('criteria_type')->nullable();
            $table->string('status')->nullable();
            $table->boolean('is_deleted')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria_level_assessments');
    }
};
