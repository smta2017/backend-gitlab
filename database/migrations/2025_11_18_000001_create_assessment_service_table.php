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
        Schema::create('assessment_services', function (Blueprint $table) {
            $table->id();
            $table->integer('assessment_id');
            $table->integer('service_id');
            $table->timestamps();
            $table->unique(['assessment_id', 'service_id'], 'assessment_service_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_services');
    }
};
