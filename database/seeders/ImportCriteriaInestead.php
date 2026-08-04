<?php

namespace Database\Seeders;

use App\Criteria;
use App\CriteriaInstead;
use App\Services\AssessmentService;
use App\Services\ReportService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Maatwebsite\Excel\Facades\Excel;

class ImportCriteriaInestead extends Seeder
{
    /**
     * Run the database seeds
     */
    public function run(): void
    {
        // $filePath = public_path('progression_V5.xlsx');
        // $filePath = public_path('progression_V6.01.xlsx');
        $filePath = public_path('progression_V6.02.xlsx');

        if (file_exists($filePath)) {

            $data = Excel::toArray([], $filePath)[1];

            $reportService = app(ReportService::class);
            $assessmentService = app(AssessmentService::class);
            $x = 1;
            foreach (array_slice($data, 1) as  $row) {
                $row = array_filter($row);
                foreach ($row as $cell) {
                    $code = $reportService->getQuestionCode($cell);
                    $criteria_id = $assessmentService->getCriteriaIdByCode($code);

                    $criteria = Criteria::where('CRITERIA_ID', $criteria_id)->first();
                    $criteria->CRITERIA_INSTEAD = $x;
                    $criteria->save();
                }
                $x++;
            }
        }
    }
}
