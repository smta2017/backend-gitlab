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
        if (Schema::hasColumn('assessment_comments', 'targeted_recommendations')) {
            Schema::table('assessment_comments', function (Blueprint $table) {
                $table->renameColumn('targeted_recommendations', 'improvement_plan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('assessment_comments', 'improvement_plan')) {
            Schema::table('assessment_comments', function (Blueprint $table) {
                $table->renameColumn('improvement_plan', 'targeted_recommendations');
            });
        }
    }
};
