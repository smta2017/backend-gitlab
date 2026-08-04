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
        Schema::table('assessment_comments', function (Blueprint $table) {
            //alter executive_position data type to text
            $table->text('executive_position')->nullable()->change();
            $table->text('next_step')->nullable()->change();
            $table->text('current_capablities')->nullable()->change();
            $table->text('improvement_plan')->nullable()->change();
            $table->integer('rate_type')->nullable()->change();
            $table->text('executive_manger_comment')->nullable();
            $table->text('executive_manger_approval')->nullable();
        });
        // pillar_comments
        Schema::table('pillar_comments', function (Blueprint $table) {
            $table->text('key_strengths')->nullable()->change();
            $table->text('key_improvement')->nullable()->change();
            $table->integer('rate_type')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_comments', function (Blueprint $table) {
            $table->string('executive_position')->nullable()->change();
            $table->string('next_step')->nullable()->change();
            $table->string('current_capablities')->nullable()->change();
            $table->string('improvement_plan')->nullable()->change();
            $table->integer('rate_type')->nullable()->change();
            $table->dropColumn('executive_manger_comment');
            $table->dropColumn('executive_manger_approval');
        });
        // pillar_comments
        Schema::table('pillar_comments', function (Blueprint $table) {
            $table->text('key_strengths')->nullable()->change();
            $table->text('key_improvement')->nullable()->change();
            $table->integer('rate_type')->nullable()->change();
        });
    }
};
