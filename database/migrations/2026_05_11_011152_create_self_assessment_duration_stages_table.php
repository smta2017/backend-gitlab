<?php

use App\Enums\DurationUnit;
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
        Schema::create('self_assessment_duration_stages', function (Blueprint $table) {
            $table->id();
            $table->integer('campaign_id')->nullable();
            $table->integer('entity_id')->nullable();
            $table->unsignedInteger('stage')->nullable();
            $table->unsignedInteger('self_assessment_duration')->nullable();
            $table->enum('self_assessment_duration_unit', [1,2])->default(DurationUnit::DAYS)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('self_assessment_duration_stages');
    }
};
