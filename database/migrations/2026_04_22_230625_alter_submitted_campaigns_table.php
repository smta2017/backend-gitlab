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
        // add skip_status,skip_reason columns
        Schema::table('submittedcampaigns', function (Blueprint $table) {
            $table->boolean('skip_status')->default(false);
            $table->text('skip_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submittedcampaigns', function (Blueprint $table) {
            $table->dropColumn('skip_status');
            $table->dropColumn('skip_reason');
        });
    }
};
