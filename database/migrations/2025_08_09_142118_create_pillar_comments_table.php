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
        Schema::create('pillar_comments', function (Blueprint $table) {
            $table->id();
            $table->integer('assessment_id');
            $table->integer('pillar_id');
            $table->integer('user_id');
            $table->integer('entity_id');
            $table->integer('campaign_id');
            $table->string('key_improvement')->nullable();
            $table->string('key_strengths')->nullable();
            $table->string('rate_type')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pillar_comments');
    }
};
