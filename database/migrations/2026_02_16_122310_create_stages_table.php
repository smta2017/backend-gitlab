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
        if (!Schema::hasTable('stages_lookup')) {

            Schema::create('stages_lookup', function (Blueprint $table) {
                $table->id();
                $table->string('stage_code')->unique();
                $table->integer('rate_type');
                $table->string('stage_ar');
                $table->string('stage_en');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stages_lookup');
    }
};
