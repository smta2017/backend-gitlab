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
        if (!Schema::hasColumn('CRITERIA', 'CRITERIA_INSTEAD')) {
            Schema::table('CRITERIA', function (Blueprint $table) {
                $table->integer('CRITERIA_INSTEAD')->nullable()->after('CRITERIA_TITLE_AR');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('CRITERIA', function (Blueprint $table) {
            if (Schema::hasColumn('CRITERIA', 'CRITERIA_INSTEAD')) {
                $table->dropColumn('CRITERIA_INSTEAD');
            }
        });
    }
};
