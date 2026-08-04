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
        Schema::create('service_unit_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_unit_id');
            $table->string('locale')->index();
            $table->string('name');

            $table->unique(['service_unit_id', 'locale']);
            $table->foreign('service_unit_id')->references('id')->on('service_units')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_unit_translations');
    }
};
