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
        Schema::table('ratings', function (Blueprint $table) {
            $table->string('assessor_comment2')->nullable();
            $table->string('visit_questions')->nullable();
            $table->text('most_views')->nullable();
            $table->text('quality_comment')->nullable();
            $table->string('quality_approval')->nullable();
            $table->text('master_assessor_comment')->nullable();
            $table->string('master_assessor_approval')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropColumn('assessor_comment2');
            $table->dropColumn('visit_questions');
            $table->dropColumn('most_views');
            $table->dropColumn('quality_comment');
            $table->dropColumn('quality_approval');
            $table->dropColumn('master_assessor_comment');
            $table->dropColumn('master_assessor_approval');
        });
    }
};
