<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update CRITERIA table set ASSESSMENT_TYPE = 2 where ASSESSMENT_TYPE is null
        DB::table('CRITERIA')
            ->whereNull('ASSESSMENT_TYPE')
            ->update(['ASSESSMENT_TYPE' => 2]);

        // 2. Copy all CRITERIA where ASSESSMENT_TYPE = 2 and insert them with ASSESSMENT_TYPE = 1
        DB::table('CRITERIA')->insertUsing(
            [
                'CRITERIA_ID',
                'QUESTION_ID',
                'CRITERIA_CD',
                'CRITERIA_TITLE_AR',
                'CRITERIA_INSTEAD',
                'CRITERIA_TYPE',
                'STATUS',
                'CRITERIA_NO',
                'is_new',
                'ASSESSMENT_TYPE',
            ],
            DB::table('CRITERIA')
                ->selectRaw('CRITERIA_ID, QUESTION_ID, CRITERIA_CD, CRITERIA_TITLE_AR, CRITERIA_INSTEAD, CRITERIA_TYPE, STATUS, CRITERIA_NO, is_new, 1 as ASSESSMENT_TYPE')
                ->where('ASSESSMENT_TYPE', 2)
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('CRITERIA')
            ->where('ASSESSMENT_TYPE', 1)
            ->delete();

        DB::table('CRITERIA')
            ->where('ASSESSMENT_TYPE', 2)
            ->update(['ASSESSMENT_TYPE' => null]);
    }
};
