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
        Schema::create('campaign_assessment_note_evidence_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_assessment_note_id')->nullable();
            $table->unsignedBigInteger('evidence_entry_file_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_assessment_note_evidence_files');
    }
};
