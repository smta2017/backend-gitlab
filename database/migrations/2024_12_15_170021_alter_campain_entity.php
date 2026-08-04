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
         Schema::table('campaign_entity', function (Blueprint $table) {
            $table->string('self_assessment_progress_percentage')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        Schema::table('campaign_entity', function (Blueprint $table) {
            $table->dropColumn('self_assessment_progress_percentage');
        });
    }
};
