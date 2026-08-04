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
        Schema::create('entities_lookups', function (Blueprint $table) {
            $table->id('ENT_ID');
            $table->string('ENT_CD', 1000);
            $table->string('ENT_NAME_AR', 1000);
            $table->string('ENT_NAME_EN', 1000)->nullable();
            $table->text('ENT_DESC_AR')->nullable();
            $table->text('ENT_DESC_EN')->nullable();
            $table->integer('PARENT_ENT_ID')->nullable();
            $table->integer('ENT_TYPE_ID')->nullable();
            $table->date('CREATED_ON')->nullable();
            $table->date('UPDATED_ON')->nullable();
            $table->decimal('DELETED_FLG', 38, 0)->nullable();
            $table->binary('LOGO')->nullable();
            $table->binary('MEDIUM_LOGO')->nullable();
            $table->binary('SMALL_LOGO')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entities_lookups');
    }
};
