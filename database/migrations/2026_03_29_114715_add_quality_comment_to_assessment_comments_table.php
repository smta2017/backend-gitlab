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
            $table->text('quality_comment')->nullable()->after('executive_manger_approval');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_comments', function (Blueprint $table) {
            $table->dropColumn('quality_comment');
        });
    }
};
