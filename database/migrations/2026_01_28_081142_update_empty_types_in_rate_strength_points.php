<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('rate_strength_points')) {
            DB::table('rate_strength_points')
                ->where('type', '')
                ->orWhereNull('type')
                ->update(['type' => 'strength']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Typically data updates like this aren't reversed easily 
        // without knowing what the previous values were, 
        // but since we are filling empties, we can leave it as is or do nothing.
    }
};
