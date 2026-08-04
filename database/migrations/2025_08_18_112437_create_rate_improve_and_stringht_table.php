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
        Schema::create('rate_stringht_points', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('rating_id');
                $table->string('criteria_code');
                $table->enum('type', ['stringht', 'improvement'])->default('stringht');
                $table->string('answer');
                $table->foreign('rating_id')->references('id')->on('ratings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rate_stringht_points');
    }
};
