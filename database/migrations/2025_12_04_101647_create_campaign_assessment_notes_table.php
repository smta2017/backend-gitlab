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
        Schema::create('campaign_assessment_notes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_assessment_id')->nullable();
            $table->string('report_page_number')->nullable();
            $table->string('targeted_criteria')->nullable();
            $table->string('change_reason')->nullable();
            $table->string('requested_change')->nullable();
            $table->string('document_page_number')->nullable();
            $table->string('center_response')->nullable();
            $table->enum('status', ['accepted', 'rejected', 'pending'])->default('pending')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_assessment_notes');
    }
};
