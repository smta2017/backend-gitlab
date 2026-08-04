<?php

namespace App\Services;

use App\Criteria;
use App\Entities\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Exporter;
use App\Exports\CampaignExport;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\Rating;
use mikehaertl\wkhtmlto\Pdf;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use RuntimeException;
use Symfony\Component\Process\Process;
use App\Enums\AssessmentType;
use App\Exports\EntityTrainingsExport;
use App\Enums\RatingType;
use App\Exports\CampaignFinalExport;
use GuzzleHttp\Client;
use App\Enums\AssessmentMatrixData;

class ReportService
{
    public function __construct(
        private readonly Exporter        $excel,
        private readonly RatingService   $ratingService,
        private readonly CampaignService $campaignService)
    {

    }

    /**
     * @param Campaign $campaign
     * @param $exportType
     * @return bool|string
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws Exception
     */
    public function getCampaignScores(Campaign $campaign, $exportType = "xlsx"): bool|string
    {

        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            throw new RuntimeException("Not authorized!", 401);
        }

       /* if ($currentUser->isEntityCoordinator()) {
            $entity = $currentUser->entity;

            $inductionDetails = $campaign->getInductionDetails($entity->id)->get()->first();
            $assessment_type = $inductionDetails->pivot->assessment_type;

            if ($assessment_type === AssessmentType::SELF_ASSESSMENT) {
                $filename = $this->getCampaignEntitySelfAssessmentFileName($campaign, $entity);
                if (Storage::exists($filename)) {
                    return $filename;
                }

                return false;
            }
        }*/

        if (!in_array($exportType, ["xlsx", "pdf"])) {
            $exportType = "pdf";
        }
        $locale = App::getLocale();
        $filename = 'campaign_' . $campaign->id . '_' . $locale . '.' . $exportType;
        $writer = null;
        if ($exportType === "pdf") {
            $writer = Excel::MPDF;
        }

        $sheets = new CampaignExport($campaign, $locale, $this->ratingService, $this->campaignService);
        $result = $this->excel->store($sheets, "public/$filename", null, $writer);
        if ($result) {
            return $filename;
        }
        return false;


    }

    /**
     * @param Campaign $campaign
     * @param string $exportType
     * @return bool|string
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function getTotalCSVReport(Campaign $campaign, string $exportType = "xlsx"): bool|string
    {
        if (!in_array($exportType, ["xlsx", "pdf"])) {
            $exportType = "xlsx";
        }
        $locale = App::getLocale();
        $filename = 'total_' . $campaign->id . '_' . $locale . '_' . md5(microtime()) . '.' . $exportType;
        $writer = null;
        if ($exportType === "pdf") {
            $writer = Excel::MPDF;
        }
        $result = $this->excel->store(new CampaignExport($campaign, $locale, $this->ratingService, $this->campaignService), "public/$filename", null, $writer);
        if ($result) {
            return $filename;
        }
        return false;
    }

    /**
     * @param Campaign $campaign
     * @param string $exportType
     * @return bool|string
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws Exception
     */
    public function getFinalCSVReport(Campaign $campaign, string $exportType = "xlsx"): bool|string
    {
        if (!in_array($exportType, ["xlsx", "pdf"])) {
            $exportType = "xlsx";
        }
        $locale = App::getLocale();
        $filename = 'final_' . $campaign->id . '_' . $locale . '_' . md5(microtime()) . '.' . $exportType;
        $writer = null;
        if ($exportType === "pdf") {
            $writer = Excel::MPDF;
        }
        $result = $this->excel->store(new CampaignFinalExport($campaign, $locale, $this, $this->campaignService), "public/$filename", null, $writer);
        if ($result) {
            return $filename;
        }
        return false;
    }

    public function getCampaignEntityTypeScores(Campaign $campaign, Entity $entity, $type = RatingType::SELF): array
    {
        $submitted = $campaign->getCampaignAllStages($entity->id);

        $ratings_sum = 0;
        $total_sections = 0;
        $ratings = [];
        $pillars = $campaign->assessment->pillars;

        $inductionDetails = $campaign->getInductionDetails($entity->id)->get()->first();
        $assessment_type = $inductionDetails->pivot->assessment_type;

        foreach ($pillars as $pillar) {
            $ratings[$pillar->id] = [$pillar->name, 0, ""];
            //echo $pillar->name ."<br>";
            //echo $pillar->id ."<br>";
            //get pillar sections
            $sections = $pillar->sections;
            foreach ($sections as $section) {
                $ratings[$pillar->id . "_" . $section->id] = [$section->name, 0, "", ""];
                //echo $section->name ."<br>";
                //add improvement plan for master assessor
                if ($type === RatingType::MATURITY) {
                    $ma_comments = $section->comments($campaign->id, $entity->id, RatingType::MATURITY)->get()->first();
                    $improvement_plan = $ma_comments->improvement_plan ?? '';
                    $ratings[$pillar->id . "_" . $section->id][2] = $improvement_plan;

                   // echo $ma_comments->section_id . "".$ma_comments->analysis_comment."<br><br>";
                    $analysis_comment = $ma_comments->analysis_comment ?? '';
                    $ratings[$pillar->id . "_" . $section->id][3] = $analysis_comment;
                }

                //get section questions
                $questions = $section->questions;

                foreach ($questions as $question) {
                   // echo "P".$pillar->id ." - E". $entity->id ." - Q".  $question->id  ." <br>";
                    $all_ratings = $this->ratingService->getFullQuestionRatings($campaign->id, $entity->id, $question->id);
                    //echo "<pre>";
                    //var_dump($all_ratings);
                    $ratings[$pillar->id . "_" . $section->id . "_" . $question->id] = [$question, 0];

                    if ($all_ratings !== null) {
                        if ($type === RatingType::SELF && $submitted['self'] && $all_ratings->count() > 0) {
                            $question_rating = $all_ratings->first()->self_score;
                            $ratings[$pillar->id . "_" . $section->id . "_" . $question->id][1] += $question_rating;
                            $ratings[$pillar->id . "_" . $section->id][1] += $question_rating;
                        } else if ($type === RatingType::MATURITY && $submitted['maturity'] && $all_ratings->count() > 0) {
                            $question_rating = $all_ratings->last()->maturity_score;
                            $ratings[$pillar->id . "_" . $section->id . "_" . $question->id][1] += $question_rating;
                            $ratings[$pillar->id . "_" . $section->id][1] += $question_rating;
                        }
                    }

                }

                if ($type === RatingType::SELF && $submitted['self']) {
                    $ratings[$pillar->id . "_" . $section->id][1] /= $this->ratingService->getSectionWeights($section->id);
                    $ratings[$pillar->id][1] += $ratings[$pillar->id . "_" . $section->id][1];
                } else if ($type === RatingType::MATURITY && $submitted['maturity']) {
                    $ratings[$pillar->id . "_" . $section->id][1] /= $this->ratingService->getSectionWeights($section->id);
                    $ratings[$pillar->id][1] += $ratings[$pillar->id . "_" . $section->id][1];
                }
            }

            /*
             if( $submitted['self'] ) {
                 $ratings[$pillar->id][1] = $ratings[$pillar->id][1] / count($sections);
                 $ratings_sum += $ratings[$pillar->id][1];
             }else if( $submitted['maturity'] ) {
                 $ratings[$pillar->id][1] = $ratings[$pillar->id][1] / count($sections);
                 $ratings_sum += $ratings[$pillar->id][1];
             }
           */

            if ($submitted['self'] || $submitted['maturity']) {
                $ratings_sum += $ratings[$pillar->id][1];
                $ratings[$pillar->id][1] /= count($sections);
                $total_sections += count($sections);
            }/*else if( $submitted['maturity'] ) {
                $ratings[$pillar->id][1] = $ratings[$pillar->id][1] / count($sections);
                $ratings_sum += $ratings[$pillar->id][1];
            }*/
        }

        $full_ratings = [];

        $pillarsChart = [];

        $max_pillar = [
            'id' => '',
            'name' => [],
            'score' => 0
        ];
        $min_pillar = [
            'id' => '',
            'name' => [],
            'score' => 5
        ];

        foreach ($ratings as $rating_key => $rating) {
            $rating_key_details = explode("_", $rating_key);

            if (array_key_exists(0, $rating_key_details) && !isset($full_ratings[$rating_key_details[0]])) {
                $score = round($rating[1]);
                $pillarsChart[] = (object)[
                    'label' => str_replace(['1- ', '2- ', '3- ', '4- ', '5- ', '1– ', '2– ', '3– ', '4– ' , 'مجال'], '', $rating[0]),
                    'value' => round($rating[1] * 20)
                ];
                $full_ratings[$rating_key_details[0]] = [
                    'name' => $rating[0],
                    'score' => $score ,
                    'sections' => [],
                    'sections_chart' => [],
                    'has_improvement_plans' => false
                ];

                if ($rating[1] == $min_pillar['score'] && !empty($min_pillar['id'])) {
                    $min_pillar['name'][] = $rating[0];
                }
                if ($rating[1] == $max_pillar['score'] && !empty($max_pillar['id'])) {
                    $max_pillar['name'][] = $rating[0];
                }

                if ($rating[1] < $min_pillar['score']) {
                    $min_pillar = [
                        'id' => $rating_key_details[0],
                        'score' => $rating[1]
                    ];
                    $min_pillar['name'][] = $rating[0];
                }
                if ($rating[1] > $max_pillar['score']) {
                    $max_pillar = [
                        'id' => $rating_key_details[0],
                        'score' => $rating[1]
                    ];
                    $max_pillar['name'][] = $rating[0];
                }
            }


            if (array_key_exists(1, $rating_key_details) && !isset($full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]])) {
                $full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]] = [
                    'name' => $rating[0],
                    'score' => round($rating[1]),
                    'questions' => [],
                    'hasCurrent' => !empty($rating[3]),
                    'hasFuture' => false,
                    'has_improvement_plans' => !empty($rating[2]),
                    'improvement_plans' => explode("\n", $rating[2]),
                    'analysis_comment' => explode("\n", $rating[3]),
                    'questions_chart' => []
                ];
                $full_ratings[$rating_key_details[0]]['sections_chart'][] = (object)[
                    'label' => $rating[0],
                    'value' => round($rating[1] * 20)
                ];
                if (!empty($rating[2])) {
                    $full_ratings[$rating_key_details[0]]['has_improvement_plans'] = true;
                }
            }

            if (array_key_exists(2, $rating_key_details) && !isset($full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]]['questions'][$rating_key_details[2]])) {

                $question =$rating[0] ;
                $score = round($rating[1]);
                $questionCode = $this->getQuestionCode($question->question_text);
                error_log($questionCode);
                if (!empty($question->title)) {
                    $question_chart_label = $this->getQuestionTitle($question->title);
                } else {
                    $question_chart_label = $this->getQuestionTitle($question->question_text) ;
                   /* $question_name_array1 = explode(') ', $question->question_text);
                    if (!empty($question_name_array1) && array_key_exists(1, $question_name_array1)) {
                        $question_name_array2 = explode(':', $question_name_array1[1]);
                        if (!empty($question_name_array2) && array_key_exists(0, $question_name_array2)) {
                            $question_chart_label = $question_name_array2[0];
                        }
                    }*/
                }

                //$question_chart_label = Str::substr($question_chart_label, 0, 27);

                $full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]]['questions_chart'][] = (object)[
                    'label' => $question_chart_label,
                    'value' => $score * 20
                ];

                $current = "";
                $future = "";

                $current_array = [];
                $future_array = [];


                if ($assessment_type === AssessmentType::SELF_ASSESSMENT) {
;                    if ($score == 1) {
                        $future = $this->getQuestionFuture($questionCode,"future3",$question->future3);
                    } else if ($score == 2) {
                        $current = $this->getQuestionCurrent($questionCode,"current2" ,$question->current2);
                        $future = $this->getQuestionFuture($questionCode,"future4",$question->future4);
                    } else if ($score == 3) {
                        $current = $this->getQuestionCurrent($questionCode,"current3" ,$question->current3);
                        $future = $this->getQuestionFuture($questionCode,"future5",$question->future5);
                    } else if ($score == 4) {
                        $current = $this->getQuestionCurrent($questionCode,"current4" ,$question->current4);
                        $future = $this->getQuestionFuture($questionCode,"future6",$question->future6);
                    } else if ($score == 5) {
                        $current = $this->getQuestionCurrent($questionCode,"current5" ,$question->current5);
                    }
                }

               // echo  $question->question_text . "-------<br>". $question->description . "current " . $current . "future".$future . "<br><br>";
                if (!empty($current)) {
                    $current_array = explode("\n", $current);
                    foreach ($current_array as $key=>$val)
                    {
                        $current_array[$key] = trim($this->removeCodeFromCurrentAndFuture($val)) ;
                    }
                    $full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]]['hasCurrent'] = true;
                }

                if (!empty($future)) {
                    $future_array = explode("\n", $future);
                    foreach ($future_array as $key=>$val)
                    {
                        $future_array[$key] = trim($this->removeCodeFromCurrentAndFuture($val));
                    }
                    $full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]]['hasFuture'] = true;
                }

                $rate = Rating::whereCampaignId($campaign->id)->whereEntityId($entity->id)->whereQuestionId($question->id)->first();

                if ($rate && $rate->answers) {
                    $cc = Criteria::whereIn('CRITERIA_CD', $rate->answers->pluck('criteria_code'))
                        ->where('STATUS', 'Completed')
                        ->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')
                        ->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')
                        ->toArray();

                    $questionCode = app(ReportService::class)->getQuestionCode($question->question_text);
                    $ip = app(assessmentService::class)->getQuestionImprovmentPlanCriterias($questionCode,$rate->score)->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();
                    
                    // Exclude answers from improvment_plan
                    $ip = array_diff_key($ip, $cc);
                } else {
                    $cc = [];
                    $ip = [];
                }

                $full_ratings[$rating_key_details[0]]['sections'][$rating_key_details[1]]['questions'][$rating_key_details[2]] = [
                    'name' => $this->getQuestionTitle($question->question_text) ,
                    'score' => $score ,
                    'current' => $current,
                    'future' => $future,
                    'current_array' => $current_array,
                    'future_array' => $future_array,
                    'answers' => $cc,
                    'improvment_plan' => $ip
                ];
            }

        }

        //$ratings_sum_without_round = $ratings_sum / count($pillars);
        $ratings_sum_without_round = $total_sections !== 0 ? $ratings_sum / $total_sections : 0;
        $ratings_sum = round($ratings_sum_without_round);

        $max_pillar['all'] = implode(' و ', $max_pillar['name']);
        $min_pillar['all'] = implode(' و ', $min_pillar['name']);


        return [
            'ratings' => $ratings,
            'ratings_sum' => $ratings_sum,
            'ratings_sum_without_round' => $ratings_sum_without_round,
            'full_ratings' => $full_ratings,
            'pillars_chart' => $pillarsChart,
            'max_pillar' => $max_pillar,
            'min_pillar' => $min_pillar,
        ];
    }

    public function getQuestionTitle($questionText)
    {
       $questionTitle = $questionText ;
       if (str_contains($questionTitle, ')')) {
            $questionTitle = explode(")",$questionTitle)[1];
        }

        if (str_contains($questionTitle, ':')) {
            $questionTitle = explode(":",$questionTitle)[0];
        }

        return trim($questionTitle) ;
    }

    public function getQuestionCurrent($code, $current,$currentFromDB)
    {
        if ($code == ""  ||  !isset(AssessmentMatrixData::getAssessment()[$code]))
            return $currentFromDB;

        if($currentFromDB != "")
            return  $currentFromDB ;
        else
            return AssessmentMatrixData::getAssessment()[$code][$current];
    }

    public function getQuestionFuture($code, $future,$futureFromDB)
    {
        if ($code == ""  ||  !isset(AssessmentMatrixData::getAssessment()[$code]))
            return $futureFromDB;

        if($futureFromDB != "")
            return $futureFromDB;
        else
             return AssessmentMatrixData::getAssessment()[$code][$future];
    }

    public function getQuestionCode($questionText)
    {
        $questionCode= $questionText ;
          if (str_contains($questionCode, ')')) {
              $questionCode = explode(")",$questionCode)[0];
          }

          if (str_contains($questionCode, '(')) {
              $questionCode = explode("(",$questionCode)[1];
          }

        return $questionCode != $questionText ?  strtoupper(trim($questionCode)) : "" ;
    }

    public  function removeCodeFromCurrentAndFuture($text)
    {
        $string= $text ;
        if (str_contains($string, '"')) {
            $array = explode('"',$string);
            if(isset($array[2]))
                $string = $array[2];
        }
        return trim($string);

    }

    public function getCampaignEntitySelfScores(Campaign $campaign, Entity $entity): array
    {
        return $this->getCampaignEntityTypeScores($campaign, $entity);
    }

    public function getCampaignEntityMaturityScores(Campaign $campaign, Entity $entity): array
    {
        return $this->getCampaignEntityTypeScores($campaign, $entity, RatingType::MATURITY);
    }

    public function getCampaignEntitySelfAssessmentFileName(Campaign $campaign, Entity $entity): string
    {
        return "SelfAssessment_" . $campaign->id . "_" . $entity->id . ".pdf";
    }

    public function getCampaignEntityMaturityAssessmentFileName(Campaign $campaign, Entity $entity): string
    {
        return "DD_" . $campaign->id . "_" . $entity->id . ".pdf";
    }

    public function getCampaignEntityExceutiveFileName(Campaign $campaign, Entity $entity): string
    {
        return "EX_" . $campaign->id . "_" . $entity->id . ".pdf";
    }

    public function prepareCommand(): void
    {
        $process = new Process(["ulimit -n 1000000"]);
        $process->run();
    }

    public function processPDF(Campaign $campaign, Entity $entity, $filename, $type = AssessmentType::SELF_ASSESSMENT): void
    {
        $toc = "toc";
        $left = '10mm';
        $right = '7mm';

        if ($type === AssessmentType::SELF_ASSESSMENT) {
            $toc = "toc_self";
            $left = '10mm';
            $right = '7mm';
        }

        $header = resource_path('views/reports/header.html');
        $footer = resource_path('views/reports/footer.html');

        $publicPath = public_path();


        $pdfPath = storage_path('app/public/' . $filename);

        //$command = "wkhtmltopdf  --header-html $header --header-spacing 10 --footer-html $footer cover $coverRoute toc --xsl-style-sheet $publicPath/report/toc/$toc.xsl $reportRoute --enable-javascript --javascript-delay 1000  $pdfPath";

        
        $client = new Client(['verify' => false]);
        //$generatedReport = route('generateReport', ['DDReport', $campaign->id, $entity->id]);
        $generatedReport = route('generateReport', [$campaign->id, $entity->id]);
        $reportFile = route('getReportFiles', ['cover', $campaign->id, $entity->id]);

        try {

            if (env('APP_ENV') == 'production') {
                $toc = $toc.'_production';
                $reportFile = str_replace('http://127.0.0.1:9090', 'https://ma-be.adaa.gov.sa', $reportFile);
                $generatedReport = str_replace('http://127.0.0.1:9090', 'https://ma-be.adaa.gov.sa', $generatedReport);
            }elseif (env('APP_ENV') == 'staging'){
                $toc = $toc.'_staging';
                $reportFile = str_replace('http://127.0.0.1:9090', 'https://10.110.119.42', $reportFile);
                $generatedReport = str_replace('http://127.0.0.1:9090', 'https://10.110.119.42', $generatedReport);

            }elseif (env('APP_ENV') == 'development'){
                $toc = $toc.'_development';
                $reportFile = str_replace('http://127.0.0.1:9090', 'http://10.110.87.19:9090', $reportFile);
                $generatedReport = str_replace('http://127.0.0.1:9090', 'http://10.110.87.19:9090', $generatedReport);
            }elseif (env('APP_ENV') == 'restore'){
                $toc = $toc.'_restore';
                $reportFile =       str_replace('http://127.0.0.1:9090', env('RESTORE_BE_URL'), $reportFile);
                $generatedReport =  str_replace('http://127.0.0.1:9090', env('RESTORE_BE_URL'), $generatedReport);

            }else{

            }


            Log::info('$generatedReport : ' . $generatedReport);
            Log::info('$reportFile : ' . $reportFile);

           // error_log("1111111111111111111");

          /*  $request = Request::create($generatedReport, 'get');
            $responseGeneratedReport = app()->handle($request);

            $request2 = Request::create($reportFile, 'get');
            $responseReportFile = app()->handle($request2);*/

             $responseGeneratedReportJson = $client->request('GET',
                  $generatedReport, ['headers' => ['Accept'=> 'application/json',],]);
                  $responseGeneratedReport = $responseGeneratedReportJson->getBody();

              $responseReportFileJson = $client->request('GET',
                  $reportFile, ['headers' => ['Accept'=> 'application/json',],]);
                  $responseReportFile = $responseReportFileJson->getBody();

              //  error_log("222222222222222222222");

            // Create a client with a base URI
            // Log::info('$responseGeneratedReport : ' . (string)$responseGeneratedReport);
            // Log::info('$responseReportFile : ' . (string)$responseReportFile);

            $pdf = new Pdf([
                'page-size' => 'A4',
                'margin-top' => '10mm',
                'margin-bottom' => '25mm',
                'margin-right' => $right,
                'margin-left' => $left,
                'binary' => '/usr/local/bin/wkhtmltopdf',
                'ignoreWarnings' => true,
                'header-spacing' => 10,
                'javascript-delay' => 1000,
                'load-error-handling' => 'ignore']);
            Log::info('$pdf : ');

            $pdf->addCover((string)$responseReportFile);
            Log::info('$addCover : ');

            $pdf->addToc([
                'xsl-style-sheet' => "$publicPath/report/toc/$toc.xsl"
            ]);
            Log::info('$addToc : ');

            $pdf->addPage((string)$responseGeneratedReport, [
                'header-html' => $header,
                'footer-html' => $footer
            ]);
            Log::info('$addPage : ');

            // $htmlPath = storage_path('app/public/test.html');

            // $pdf = new Pdf;
            // $pdf->addPage($htmlPath);

            // Log::info('$send() : ' . $pdf->send(cd p));

            if (!$pdf->saveAs($pdfPath)) {
                Log::error("PDF ERROR: {$pdf->getError()}");
                Log::error("PDF COMMAND: {$pdf->getCommand()}");
            }

            Log::info('$saveAs : ');

          }
           catch (\Exception $e) {
             Log::info('$$e->getMessage() : ' . $e->getMessage());
          }

    }

    /**
     * @param Campaign $campaign
     * @param Entity $entity
     * @param $filename
     * @param bool $force
     * @return void
     * @throws FilesystemException
     */
    public function processExecutivePDF(Campaign $campaign, Entity $entity, $filename, bool $force = false): void
    {
        $exists = Storage::disk('local')->has($filename);
        if (!$exists || $force) {
            $this->prepareCommand();

            $header = route('getReportFiles', ['executive.header', $campaign->id, $entity->id]);
            $footer = resource_path('views/reports/executive/footer.html');
            $reportRoute = route('generateExecutiveReport', [$campaign->id, $entity->id]);
            $pdfPath = storage_path('app/public/' . $filename);

            //$command = "bash wkhtmltopdf --header-html $header --footer-html $footer $report --enable-javascript --javascript-delay 1000 $pdfPath";

            $pdf = new Pdf([
                //'quiet' => true,
                'page-size' => 'A4',
                'margin-top' => '10mm',
                'margin-bottom' => '25mm',
                'binary' => '/usr/local/bin/wkhtmltopdf',
                'ignoreWarnings' => true,
		'load-error-handling' => 'ignore',
		'disable-smart-shrinking'
            ]);

            $pdf->addPage($reportRoute, [
                'header-html' => $header,
                'footer-html' => $footer,
                'enable-javascript' => true,
                'javascript-delay' => 1000,
            ]);


            if (!$pdf->saveAs($pdfPath)) {
                Log::error("PDF ERROR: {$pdf->getError()}");
                Log::error("PDF COMMAND: {$pdf->getCommand()}");
            }


            $pdf->saveAs($pdfPath);
        }
    }

    /**
     * @param Campaign $campaign
     * @param Entity $entity
     * @param bool $force
     * @return string
     * @throws FilesystemException
     */
    public function processSelfAssessmentPDF(Campaign $campaign, Entity $entity, bool $force = false): string
    {
        $filename = $this->getCampaignEntitySelfAssessmentFileName($campaign, $entity);
        $exists = Storage::disk('local')->has($filename);
        //echo "File Name :".$filename;
        //echo "Exist :".$exists;
        //die($exists);

        if (!$exists || $force) {
            $this->processPDF($campaign, $entity, $filename);
        }
        return $filename;
    }

    /**
     * @param Campaign $campaign
     * @param Entity $entity
     * @param bool $force
     * @return string
     * @throws FilesystemException
     */
    public function processMaturityAssessmentPDF(Campaign $campaign, Entity $entity, bool $force = false): string
    {
        $filename = $this->getCampaignEntityMaturityAssessmentFileName($campaign, $entity);
        $exists = Storage::disk('local')->has($filename);
        if (!$exists || $force) {
            $this->processPDF($campaign, $entity, $filename, AssessmentType::DEEP_DIVE);
        }
        return $filename;
    }

    /**
     * @param Campaign $campaign
     * @param Entity $entity
     * @param bool $force
     * @return string
     * @throws FilesystemException
     */
    public function processExecutiveSummaryPDF(Campaign $campaign, Entity $entity, bool $force = false): string
    {
        $filename = $this->getCampaignEntityExceutiveFileName($campaign, $entity);
        $this->processExecutivePDF($campaign, $entity, $filename, $force);
        return $filename;
    }


    public function createFileToken($filename): string
    {
        return md5("Download " . $filename);
    }

    public function validateToken($filename, $token): bool
    {
        return true;//$token == $this->createFileToken($filename);
    }

    /**
     * @param $trainingService
     * @param int $entity_id
     * @return bool|string
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     */
    public function generateTrainingCSV($trainingService, int $entity_id): bool|string
    {
        $filename = "reports_trainings_" . $entity_id . ".xlsx";
        $result = $this->excel->store(new EntityTrainingsExport($trainingService, $entity_id), "public/$filename", null, null);
        if ($result) {
            return $filename;
        }
        return false;
    }

    /**
     * @param Campaign $campaign
     * @param Entity $entity
     * @param $assessment_type
     * @return float
     */
    public function getLastScore(Campaign $campaign, Entity $entity, $assessment_type): float
    {
        $ratings = [
            'ratings_sum' => 0
        ];
        if ($assessment_type === AssessmentType::SELF_ASSESSMENT) {
            $ratings = $this->getCampaignEntitySelfScores($campaign, $entity);
        } elseif ($assessment_type === AssessmentType::DEEP_DIVE) {
            $ratings = $this->getCampaignEntityMaturityScores($campaign, $entity);
        }
        return round($ratings['ratings_sum']);
    }


}

