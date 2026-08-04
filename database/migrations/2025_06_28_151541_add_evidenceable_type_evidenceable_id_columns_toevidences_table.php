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
        Schema::table('evidences', function (Blueprint $table) {
            // Drop the foreign key constraint *before* changing the columns
            $table->dropForeign('evidences_ibfk_1'); // Use actual FK name
        });

        Schema::table('evidences', function (Blueprint $table) {
            // Now safely add morphs
            $table->morphs('evidencable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evidences', function (Blueprint $table) {
            $table->dropMorphs('evidencable');
        });
    }
};
