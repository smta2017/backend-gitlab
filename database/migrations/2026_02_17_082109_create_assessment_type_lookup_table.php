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
        if (!Schema::hasTable('assessment_type_lookup')) {
            Schema::create('assessment_type_lookup', function (Blueprint $table) {
                $table->id();
                $table->string('assessment_type_ar');
                $table->string('assessment_type_en');
                $table->string('code')->unique();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_type_lookup');
    }
};
