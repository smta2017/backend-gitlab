<?php

namespace Database\Seeders;

use App\Criteria;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Entities\Question;
use App\Entities\QuestionTranslation;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;


class CleanUpAIPCriteriaTable extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reportService = \App::make(ReportService::class);

        foreach (QuestionTranslation::all() as $question) {
            $qusCode = $reportService->getQuestionCode($question->question_text);
            Question::where('id', $question->question_id)->update(['code' => $qusCode]);
        }

        $derty_criterias = Criteria::where('STATUS' ,'Completed')->where('CRITERIA_TYPE' ,'QUESTION_CURRENT_CAPABLITIES')->orderBy('CRITERIA_CD')->distinct()->pluck('CRITERIA_CD');

        foreach ($derty_criterias as $criteria) {
        $ok_criteria = Criteria::where('CRITERIA_CD',$criteria)->where('STATUS' ,'Completed')->where('CRITERIA_TYPE' ,'QUESTION_CURRENT_CAPABLITIES')->latest('CRITERIA_ID')->first();
                       Criteria::where('CRITERIA_CD',$criteria)->where('STATUS' ,'Completed')->where('CRITERIA_TYPE' ,'QUESTION_CURRENT_CAPABLITIES')->where('CRITERIA_ID','<>',$ok_criteria->CRITERIA_ID)->delete();
        }
    }
}
