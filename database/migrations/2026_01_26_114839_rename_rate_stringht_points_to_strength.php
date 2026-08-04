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
        if (Schema::hasTable('rate_stringht_points')) {
            Schema::rename('rate_stringht_points', 'rate_strength_points');
        }

        if (Schema::hasTable('rate_strength_points')) {
            // Update the enum data
            DB::table('rate_strength_points')
                ->where('type', 'stringht')
                ->update(['type' => 'strength']);

            // Update column definition if necessary (Laravel 10 handles this)
            Schema::table('rate_strength_points', function (Blueprint $table) {
                $table->enum('type', ['strength', 'improvement'])->default('strength')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rate_strength_points')) {
            Schema::table('rate_strength_points', function (Blueprint $table) {
                $table->enum('type', ['stringht', 'improvement'])->default('stringht')->change();
            });

            DB::table('rate_strength_points')
                ->where('type', 'strength')
                ->update(['type' => 'stringht']);

            Schema::rename('rate_strength_points', 'rate_stringht_points');
        }
    }
};
