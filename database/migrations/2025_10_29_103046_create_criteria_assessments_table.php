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
        Schema::create('criteria_assessments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assessment_id')->nullable();
            $table->unsignedBigInteger('criteria_id')->nullable();
            $table->unsignedBigInteger('question_id')->nullable();
            $table->string('criteria_cd')->nullable();
            $table->string('criteria_title_ar')->nullable();
            $table->text('criteria_instead')->nullable();
            $table->string('criteria_type')->nullable();
            $table->string('status')->nullable();
            $table->integer('criteria_no')->nullable();
            $table->boolean('is_new')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria_assessments');
    }
};
