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
        Schema::create('survey_entity_details', function (Blueprint $table) {
            $table->id();
            $table->integer("entity_id");
            $table->integer("campaign_id");
            $table->text('notes')->nullable();
            $table->text('suggestions')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['campaign_id', 'entity_id'], 'unique_index');

        });

        Schema::create('survey_entity_answers', function (Blueprint $table) {
            $table->id();
            $table->integer("survey_entity_details_id");
            $table->integer("question_id");
            $table->tinyInteger('answer');
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['survey_entity_details_id', 'question_id'], 'unique_index');

        });




    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
