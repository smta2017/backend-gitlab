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

        $query = DB::select('select DISTINCT(assessment_id)  from campaigns c where date(created_at) > "2025-03-20"');
        foreach ($query as  $value) {
          
            $assessment_id = $value->assessment_id;
                //copy criteria table to criteria_assessments linked by assessment id
                DB::table('criteria_assessments')->insertUsing(
                    [
                        'assessment_id',
                        'criteria_id',
                        'question_id',
                        'criteria_cd',
                        'criteria_title_ar',
                        'criteria_instead',
                        'criteria_type',
                        'status',
                        'criteria_no',
                        'is_new'
                    ],
                    DB::table('CRITERIA')->selectRaw(
                        '? as assessment_id, CRITERIA_ID, QUESTION_ID, CRITERIA_CD, CRITERIA_TITLE_AR, CRITERIA_INSTEAD, CRITERIA_TYPE, STATUS, CRITERIA_NO, IS_NEW',
                        [$assessment_id]
                    )
                );

            }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
