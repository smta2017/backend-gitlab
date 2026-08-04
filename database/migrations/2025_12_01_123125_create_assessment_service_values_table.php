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
        Schema::create('assessment_service_values', function (Blueprint $table) {
            $table->id();
            $table->integer('assessment_id');
            $table->integer('user_id');
            $table->integer('entity_id');
            $table->integer('campaign_id');
            $table->integer('service_id');
            $table->string('value');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_service_values');
    }
};
