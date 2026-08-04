<?php

namespace App\Http\Controllers\API\V1;

use App\Criteria;
use App\Entities\Entity;
use App\Entities\User;
use App\Services\CampaignService;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Entities\Campaign;
use App\Entities\Rating;
use App\Services\ReportService;
use App\Helpers\API\Client as ApiClient;
use  App\Enums\LogType;
use App\Services\LogsService;
use App\Services\TrainingService;
use App\Enums\AssessmentType;
use App\Services\EntityService;
use App\Enums\ReportType;
use App\Services\AssessmentService;
use App\Services\AssessorService;
use App\Services\OracleBiPublisherService;
use App\Entities\SubmittedCampaigns;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;
use JsonException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{

    public function __construct(
        private readonly ReportService   $reportService,
        private readonly CampaignService $campaignService,
        private readonly TrainingService $trainingService,
        private readonly LogsService     $logsService,
        private readonly AssessmentService     $assessmentService,
        private readonly EntityService   $entityService,
        private readonly OracleBiPublisherService $oracleBiPublisherService
    ) {}

    /**
     * get total CSV report
     *
     * @param int $campaignID
     * @param Request $request
     * @return Response|ResponseFactory
     */
    public function getCampaignScores(int $campaignID, Request $request): Response|ResponseFactory
    {
        $type = $request->input('type');
        try {
            $campaign = $this->campaignService->find($campaignID);
            $sheet  = str_replace(".", "!!", $this->reportService->getCampaignScores($campaign, $type));
            $token = $this->reportService->createFileToken($sheet);
            $url = route('getFile', [$sheet, $token]);

            //this is to fix link in the (اصدار التقرير) button
            $url = $this->filterGetCampaignScoresUrlDependOnEnv($url);
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('reports.failed'), $e->getMessage());
        }

        //logs: export campaign report (CSV)
        $log_parameters = array(
            array(
                'parameter_name' => LogType::campaign_id,
                'parameter_value' => $campaign->id,
            ),
            array(
                'parameter_name' => LogType::campaign_name_en,
                'parameter_value' => $campaign->translate('en')->name,
            ),
            array(
                'parameter_name' => LogType::campaign_name_ar,
                'parameter_value' => $campaign->translate('ar')->name,
            ),
        );
        $action_name = LogType::actions["export_campaign_report"];
        $this->logsService->create_logs($action_name, $log_parameters);

        return ApiClient::respondSuccess(__('reports.success'), compact('sheet1', 'url'));
    }

    public function filterGetCampaignScoresUrlDependOnEnv($url)
    {
        if (env('APP_ENV') == 'production') {
            $url = str_replace('ma.adaa-be.adaa.gov.sa', env('ASSET_URL_PROD'), $url);
            $url = str_replace('http://127.0.0.1:9090', env('ASSET_URL_PROD'), $url);
            $url = str_replace('10.110.128.17', 'ma-be.adaa.gov.sa', $url);
            $url = str_replace('10.110.128.18', 'ma-be.adaa.gov.sa', $url);
        } elseif (env('APP_ENV') == 'staging') {

            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.119.42', '10.110.119.42', $url);
        } elseif (env('APP_ENV') == 'development') {
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('10.110.119.42', '10.110.87.19', $url);
        } else {
        }
        return $url;
    }

    /**
     * generate self assessment/deep dive PDF report
     * @param Campaign $campaign
     * @param Entity $entity
     * @return Factory|View
     * @throws JsonException
     */
    public function generateCampaignEntityReport(Campaign $campaign, Entity $entity)
    {
        App::setLocale('ar');
        Log::info('$generateCampaignEntityReport ');

        $campaign_entity = $campaign->getInductionDetails($entity->id)->get()->first();
        $induction_meeting_date = $this->campaignService->inductionMeetingDate($campaign, $entity);
        $assessment_type = $campaign_entity->pivot->assessment_type;
        $self_assessment_date = $this->campaignService->getSelfAssessmentSubmissionDate($campaign, $entity, true);
        Log::info('$assessment_type === AssessmentType::SELF_ASSESSMENT ');

        if ($assessment_type === AssessmentType::SELF_ASSESSMENT) {
            $ratings = $this->reportService->getCampaignEntitySelfScores($campaign, $entity);
            $submissionDate = $this->campaignService->getSelfAssessmentSubmissionDate($campaign, $entity, true);
        } else {
            $ratings = $this->reportService->getCampaignEntityMaturityScores($campaign, $entity);
            $submissionDate = $this->campaignService->getMaturityAssessmentSubmissionDate($campaign, $entity, true);
        }
        Log::info('$pillars = $campaign->assessment->pillars ');

        $pillars = $campaign->assessment->pillars;

        $pillar_names = $pillars->implode('name', '، ‏و');
        //dd($ratings['ratings_sum']);
        $data = [
            'entity' => $entity,
            'pillars' => $pillars,
            'ratings_sum' => round($ratings['ratings_sum']),
            'ratings_sum_without_round' => $ratings['ratings_sum_without_round'],
            'full_ratings' => $ratings['full_ratings'],
            'pillars_chart' => json_encode($ratings['pillars_chart'], JSON_THROW_ON_ERROR),
            'pillar_names' => $pillar_names,
            'submissionDate' => $submissionDate,
            'self_assessment_date' => $self_assessment_date,
            'assessment_type' => $assessment_type,
            'induction_meeting_date' => $induction_meeting_date,
            'max_pillar' => $ratings['max_pillar'],
            'min_pillar' => $ratings['min_pillar']
        ];

        Log::info('data ');

        if ($assessment_type === AssessmentType::DEEP_DIVE) {
            Log::info('$reports.DDReport ');

            return view("reports.DDReport", $data);
        }
        Log::info('$reports.ecEntityReport ');

        return view("reports.ecEntityReport", $data);
    }



    public function getLogoUrl()
    {

        if (env('APP_ENV') == 'production') {
            $url = 'https://ma.adaa.gov.sa';
        } elseif (env('APP_ENV') == 'staging') {
            $url = 'https://10.110.119.42';
        } elseif (env('APP_ENV') == 'development') {
            $url = 'http://10.110.87.19';
        } else {
            $url = 'localhost:8000';
        }

        return $url;
    }

    /**
     * helper function to get header/footer/cover for PDF report
     * @param string $file
     * @param Campaign $campaign
     * @param Entity $entity
     * @param Request $request
     * @return Factory|View
     */
    public function getReportFiles(string $file, Campaign $campaign, Entity $entity, Request $request): Factory|View
    {
        App::setLocale('ar');
        $assessment_type = $this->campaignService->getAssessmentType($campaign, $entity);
        if ($assessment_type === AssessmentType::SELF_ASSESSMENT) {
            $submissionDate = $this->campaignService->getSelfAssessmentSubmissionDate($campaign, $entity);
        } else {
            $submissionDate = $this->campaignService->getMaturityAssessmentSubmissionDate($campaign, $entity);
        }
        $pillars = $campaign->assessment->pillars;
        $ratings = $this->reportService->getCampaignEntityMaturityScores($campaign, $entity);
        $pillar_names = $pillars->implode('name', '، ‏و');



        $data = [
            'entity' => $entity,
            'submissionDate' => $submissionDate,
            'pillars' => $pillars,
            'ratings_sum' => round($ratings['ratings_sum']),
            'full_ratings' => $ratings['full_ratings'],
            'pillars_chart' => json_encode($ratings['pillars_chart'], JSON_THROW_ON_ERROR),
            'pillar_names' => $pillar_names,
            'assessment_type' => $assessment_type,
            'logo' => $entity->logo, // $this->getLogoUrl()."/logo/" . $entity->id,
            'logoUrl' => $this->getLogoUrl() . "/logo/" . strtoupper($entity->code) . ".png",

        ];

        return view("reports." . $file, $data);
    }


    /**
     * generate executive summary report
     * @param Campaign $campaign
     * @param Entity $entity
     * @param Request $request
     * @return Factory|View
     * @throws JsonException
     */
    public function getExecutiveReport(Campaign $campaign, Entity $entity, Request $request): Factory|View
    {
        $campaign_entity = $campaign->getInductionDetails($entity->id)->get()->first();
        $assessment_type = $campaign_entity->pivot->assessment_type;
        if ($assessment_type === AssessmentType::DEEP_DIVE) {
            App::setLocale('ar');

            $ratings = $this->reportService->getCampaignEntityMaturityScores($campaign, $entity);



            $pillars = $campaign->assessment->pillars;
            $pillar_names = $pillars->implode('name', '، ‏و');
            $data = [
                'entity' => $entity,
                'pillars' => $pillars,
                'ratings_sum' => round($ratings['ratings_sum']),
                'full_ratings' => $ratings['full_ratings'],
                'pillars_chart' => json_encode($ratings['pillars_chart'], JSON_THROW_ON_ERROR),
                'pillar_names' => $pillar_names,
                'assessment_type' => $assessment_type,
                'logo' => $this->getLogoUrl() . "/logo/" . $entity->id,
                'submissionDate' => $this->campaignService->getMaturityAssessmentSubmissionDate($campaign, $entity)
            ];


            return view("reports.executive.content", $data);
        }

        abort(404, "Not Found");
    }

    /**
     * generate entity trainings CSV report
     * @param int $entity_id
     * @return ResponseFactory|Response
     */
    public function exportEntityTrainings(int $entity_id): Response|ResponseFactory
    {
        try {
            $sheet = $this->reportService->generateTrainingCSV($this->trainingService, $entity_id);
            $token = $this->reportService->createFileToken($sheet);
            $url = route('getFile', [$sheet, $token]);
            $url = $this->filterExportEntityTrainingsUrlDependOnEnv($url);
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('reports.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('reports.success'), compact('sheet2', 'url'));
    }

    public function filterExportEntityTrainingsUrlDependOnEnv($url)
    {
        if (env('APP_ENV') == 'production') {
            $url = str_replace('ma.adaa-be.adaa.gov.sa', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma.adaa.gov.sa', $url);
            $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa', $url);
            $url = str_replace('ma-be.adaa.gov.sa', 'ma.adaa.gov.sa', $url);
        } elseif (env('APP_ENV') == 'staging') {

            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma-stg.adaa.gov.sa', $url);
            $url = str_replace('10.110.128.17', '10.110.119.42', $url);
            $url = str_replace('10.110.119.42', '10.110.119.42', $url);
        } elseif (env('APP_ENV') == 'development') {
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('http://127.0.0.1', 'https://ma-dev.adaa.gov.sa', $url);
            $url = str_replace('10.110.128.17', '10.110.87.19', $url);
            $url = str_replace('10.110.119.42', '10.110.87.19', $url);
        } else {
        }
        return $url;
    }


    /**
     * get last 10 submitted entities either self assessment or deep dive
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function getDashboardChart(Request $request): Response|ResponseFactory
    {
        //get last 10 submitted entities
        try {
            $params = $request->only('filters');
            $last_submitted_entities = $this->campaignService->lastSubmittedEntities($params);
            $total = $last_submitted_entities['count'];
            $entities = [];
            if (!empty($last_submitted_entities)) {
                foreach ($last_submitted_entities['results'] as $item) {
                    $entity = $this->entityService->getWithTrashed($item->entity_id);
                    $campaign = $this->campaignService->find($item->campaign_id);

                    $entity = $this->entityService->adjustEntityName($entity);

                    $entities[] = [
                        'entity' => $entity,
                        'campaign' => $campaign,
                        'finished_at' => $item->finished_at,
                        'finished_score' => $item->finished_score
                    ];
                }
            }
        } catch (Exception $e) {
            return ApiClient::respondError(400, __('reports.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('reports.success'), compact('entities', 'total'));
    }

    /**
     * get list of campaigns years
     * @return ResponseFactory|Response
     */
    public function getYears(): Response|ResponseFactory
    {
        $years = $this->campaignService->getCampaignYears();
        return ApiClient::respondSuccess(__('reports.success'), compact('years'));
    }

    /**
     * NOT USED: get list of campaign entity types for reports tap
     * @param Campaign $campaign
     * @param Entity $entity
     * @return ResponseFactory|Response
     */
    public function getTypes(Campaign $campaign, Entity $entity): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            return ApiClient::respondError(401, "Unauthorized");
        }

        $allTypes = $this->campaignService->getCampaignEntityReportTypes($campaign, $entity, $currentUser);

        $types = [];

        if (!empty($allTypes)) {
            foreach ($allTypes as $type) {
                $types[] = [
                    'type_ar' => trans('report.types.' . $type, [], 'ar'),
                    'type_en' => trans('report.types.' . $type, [], 'en')
                ];
            }
        }

        return ApiClient::respondSuccess(__('reports.success'), compact('types'));
    }

    /**
     * generate report submit from reports tap
     * @param $type
     * @param $campaign_id
     * @param null $entity_id
     * @return ResponseFactory|Response
     * @throws FilesystemException
     */
    public function generateReport($type, $campaign_id, $entity_id = null): Response|ResponseFactory
    {

        /** @var User|null $currentUser */
        $currentUser = auth('api')->user() ?? User::find(549);

        if ($currentUser === null) {
            return ApiClient::respondError(401, "Unauthorized");
        }

        if (
            !$currentUser->isAdmin() &&
            !$currentUser->isEntityCoordinator() &&
            !$currentUser->isAssessor() &&
            !$currentUser->isAdvisor() &&
            !$currentUser->isExecutiveManager() &&
            !$currentUser->isMasterAssessor()
        ) {
            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }

        try {
            $sheet = "";

            $campaign = $this->campaignService->findWithTrashed($campaign_id);
            // Load assessment relationship to access assessment_year
            $campaign->load('assessment');

            if (!empty($entity_id)) {
                $entity = $this->entityService->getWithTrashed($entity_id);
            }

            // Check if assessment_year > 2025 and use Oracle BI Publisher for PDF reports
            // $assessmentYear = $campaign->isOldReport();
            // $useOracleBi = (!empty($assessmentYear) && $assessmentYear && !empty($entity)) ? $assessmentYear : false;


            $assessmentYear = $campaign->assessment->assessment_year ?? null;
            $useOracleBi = !empty($assessmentYear) && $assessmentYear > 2025 && !empty($entity);



            switch ($type) {
                case ReportType::FINAL_CSV:
                    if ($currentUser->isAdmin()) {
                        $sheet = $this->reportService->getFinalCSVReport($campaign);
                    }
                    break;

                case ReportType::SA_PDF:
                    if (empty($entity)) {
                        return ApiClient::respondError(400, __('reports.failed'), "Entity not found");
                    }

                    // $P_YER = '2025';
                    // $P_ENT = $entity->code;
                    // $R_COM = (string)$campaign->id;
                    // $R_VER = (string)SubmittedCampaigns::FINAL_STAGE;

                    if ($useOracleBi) {
                        // Use Oracle BI Publisher for assessment_year > 2025
                        //'/ADAA/Maturity/Maturity_DeepDive/Maturity_DeepDive.xdo';
                        $reportPath = config('services.oracle_bi_publisher.report_path');
                        $parameters = [
                            'P_YER' => [$assessmentYear],
                            'P_ENT' => [$entity->code],
                            'R_COM' => [(string)$campaign->id],
                            'R_VER' => [(string)"7"],
                        ];

                        $filename = 'SelfAssessment_' . $campaign->id . '_' . $entity->id;
                        $sheet = $this->oracleBiPublisherService->generateAndSaveReport(
                            $reportPath,
                            'pdf',
                            $parameters,
                            $filename
                        );
                    } else {
                        $sheet = $this->reportService->processSelfAssessmentPDF($campaign, $entity, true);
                    }
                    break;

                case ReportType::DD_PDF:
                    if (empty($entity)) {
                        return ApiClient::respondError(400, __('reports.failed'), "Entity not found");
                    }

                    if ($useOracleBi) {
                        // Use Oracle BI Publisher for assessment_year > 2025
                        $reportPath = config('services.oracle_bi_publisher.report_path');
                        $parameters = [
                            'P_YER' => [$assessmentYear],
                            'P_ENT' => [$entity->code],
                            'R_COM' => [(string)$campaign->id],
                            'R_VER' => [(string)"7"],
                        ];

                        $filename = 'DD_' . $campaign->id . '_' . $entity->id;
                        $sheet = $this->oracleBiPublisherService->generateAndSaveReport(
                            $reportPath,
                            'pdf',
                            $parameters,
                            $filename
                        );
                    } else {
                        $sheet = $this->reportService->processMaturityAssessmentPDF($campaign, $entity, true);
                    }
                    break;

                case ReportType::EX_PDF:
                    if (empty($entity)) {
                        return ApiClient::respondError(400, __('reports.failed'), "Entity not found");
                    }

                    if ($useOracleBi) {
                        // Use Oracle BI Publisher for assessment_year > 2025
                        $reportPath = config('services.oracle_bi_publisher.report_path');
                        $parameters = [
                            'P_YER' => [$assessmentYear],
                            'P_ENT' => [$entity->code],
                            'R_COM' => [(string)$campaign->id],
                            'R_VER' => [(string)"7"],
                        ];

                        $filename = 'EX_' . $campaign->id . '_' . $entity->id;
                        $sheet = $this->oracleBiPublisherService->generateAndSaveReport(
                            $reportPath,
                            'pdf',
                            $parameters,
                            $filename
                        );
                    } else {
                        $sheet = $this->reportService->processExecutiveSummaryPDF($campaign, $entity, true);
                    }
                    break;

                case ReportType::TRAINING_CSV:
                    if (empty($entity)) {
                        return ApiClient::respondError(400, __('reports.failed'), "Entity not found");
                    }
                    $sheet = $this->reportService->generateTrainingCSV($this->trainingService, $entity->id);
                    break;

                case ReportType::FULL_CSV:
                default:
                    $sheet = $this->reportService->getCampaignScores($campaign);
                    break;
            }

            if (empty($sheet)) {
                throw new RuntimeException("Not authorized!");
            }
            $token = $this->reportService->createFileToken($sheet);
            $url = route('getFile', [$sheet, $token]);
            $url = $this->filterGenerateReportUrlDependOnEnv($url);

            return ApiClient::respondSuccess(__('reports.success'), compact('sheet', 'url'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('reports.failed'), $e->getMessage());
        }
    }

    public function filterGenerateReportUrlDependOnEnv($url)
    {
        if (env('APP_ENV') == 'production') {
            //$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);

            //$url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma.adaa-be.adaa.gov.sa', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa', $url);
            $url = str_replace('ma-be.adaa.gov.sa', 'ma.adaa.gov.sa', $url);
        } elseif (env('APP_ENV') == 'staging') {
            //$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);
            //$url = str_replace('10.110.128.17', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', '10.110.119.42', $url);
            $url = str_replace('10.110.119.42', '10.110.119.42', $url);
        } elseif (env('APP_ENV') == 'development') {
            //$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);
            //$url = str_replace('10.110.128.17', 'ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi/api/v1', $url);
            $url = str_replace('10.110.128.17', '10.110.87.19', $url);
            $url = str_replace('10.110.119.42', '10.110.87.19', $url);
        } elseif (env('APP_ENV') == 'restore') {
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'http://10.110.161.91:9090', $url);
            $url = str_replace('10.110.128.17', '10.110.161.91', $url);
            $url = str_replace('10.110.119.42', '10.110.161.91', $url);
        } else {
        }
        return $url;
    }

    /**
     * Generate Oracle BI Publisher report
     *
     * @param Request $request
     * @return Response|ResponseFactory
     */
    public function generateOracleBiReport(Request $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            return ApiClient::respondError(401, "Unauthorized");
        }

        $request->validate([
            'report_path' => 'sometimes|string',
            'format' => 'sometimes|string|in:pdf,xlsx,html',
            'parameters' => 'sometimes|array',
            'save_file' => 'sometimes|boolean',
            'filename' => 'sometimes|string',
        ]);

        try {
            $reportPath = config('services.oracle_bi_publisher.report_path');
            $format = $request->input('format', 'pdf');
            $parameters = $request->input('parameters', []);
            $saveFile = $request->input('save_file', true);
            $filename = $request->input('filename');

            if ($saveFile) {
                $sheet = $this->oracleBiPublisherService->generateAndSaveReport(
                    $reportPath,
                    $format,
                    $parameters,
                    $filename
                );

                $token = $this->reportService->createFileToken($sheet);
                $url = route('getFile', [$sheet, $token]);
                $url = $this->filterGenerateReportUrlDependOnEnv($url);

                return ApiClient::respondSuccess(__('reports.success'), compact('sheet', 'url'));
            } else {
                $reportContent = $this->oracleBiPublisherService->generateReport(
                    $reportPath,
                    $format,
                    $parameters
                );

                return response($reportContent)
                    ->header('Content-Type', $this->getContentTypeForFormat($format))
                    ->header('Content-Disposition', 'attachment; filename="report.' . $format . '"');
            }
        } catch (Exception $e) {
            Log::error('Oracle BI Publisher Report Generation Failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ApiClient::respondError(500, __('reports.failed'), $e->getMessage());
        }
    }

    /**
     * Get content type for report format
     *
     * @param string $format
     * @return string
     */
    private function getContentTypeForFormat(string $format): string
    {
        return match ($format) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'html' => 'text/html',
            default => 'application/octet-stream',
        };
    }
}
