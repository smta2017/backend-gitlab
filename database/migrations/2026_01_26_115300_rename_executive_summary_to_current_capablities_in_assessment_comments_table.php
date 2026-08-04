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
        if (Schema::hasColumn('assessment_comments', 'executive_summary')) {
            Schema::table('assessment_comments', function (Blueprint $table) {
                $table->renameColumn('executive_summary', 'current_capablities');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('assessment_comments', 'current_capablities')) {
            Schema::table('assessment_comments', function (Blueprint $table) {
                $table->renameColumn('current_capablities', 'executive_summary');
            });
        }
    }
};
