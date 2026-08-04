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
        Schema::table('pillars', function (Blueprint $table) {
            $table->string('code')->nullable()->index(); 
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->string('code')->nullable()->index(); 
        });

        Schema::table('assessment_comments', function (Blueprint $table) {
            $table->string('executive_position')->nullable(); 
            $table->string('next_step')->nullable(); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pillars', function (Blueprint $table) {
            $table->dropColumn('code');     
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->dropColumn('code'); 
        });

        Schema::table('assessment_comments', function (Blueprint $table) {
            $table->dropColumn(['executive_position', 'next_step']); 
        });
    }
};
