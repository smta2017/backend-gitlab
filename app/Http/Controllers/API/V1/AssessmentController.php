<?php

namespace App\Http\Controllers\API\V1;

use App\AssessmentComment;
use App\AssessmentServiceValue;
use App\CampaignEntity;
use App\Criteria;
use App\CriteriaAssessment;
use App\CriteriaLevelAssessment;
use App\CriteriaRate;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\AssessmentType;
use App\Enums\RatingType;
use App\Enums\Role;
use App\Http\Requests\API\V1\Assessment\SaveRatingRequest;
use App\Http\Requests\API\V1\Assessment\SaveRatingRequestEC;
use App\Http\Requests\API\V1\Assessment\ViewRequest;
use App\Notifications\ECSubmitAssessment;
use App\Notifications\MASubmitAssessment;
use App\Notifications\SurveyEmail;
use App\SelfAssessmentDurationStage;
use App\Services\AssessmentService;
use App\Services\CampaignService;
use App\Services\EvidenceService;
use App\Services\NotificationService;
use App\Services\PillarService;
use App\Services\RatingService;
use App\Services\ReportService;
use App\Services\SectionService;
use App\Services\EntityService;
use Exception;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Helpers\API\Client as ApiClient;
use App\Http\Requests\API\V1\Assessment\CreateRequest;
use App\Entities\Assessment;
use App\Entities\CommentSection;
use App\Entities\Rating;
use App\Entities\SubmittedCampaigns;
use App\Services\LogsService;
use  App\Enums\LogType;
use App\Entities\User;
use App\PillarComment;
use App\RateStrengthPoint;
use App\Service;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;


class AssessmentController extends Controller
{
    public function __construct(
        private readonly AssessmentService $assessmentService,
        private readonly PillarService     $pillarService,
        private readonly SectionService    $sectionService,
        private readonly RatingService     $ratingService,
        private readonly CampaignService   $campaignService,
        private readonly EntityService     $entityService,
        private readonly ReportService     $reportService,
        private readonly EvidenceService   $evidenceService,
        private readonly LogsService       $logsService
    ) {}

    public function index(Request $request): Response|ResponseFactory
    {

        try {

            //  ApiClient::validateUserCan('view_all', new Assessment());
            $params = $request->all();
            $assessments = $this->assessmentService->all($params);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, __('assessments.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('assessments.listing.success'), compact('assessments'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param CreateRequest $request
     * @return Response|ResponseFactory
     */
    public function store(CreateRequest $request): Response|ResponseFactory
    {
        $allFields = $request->all();

        //create the assessment
        try {
            // ApiClient::validateUserCan('create', new Assessment());
            $assessment = $this->assessmentService->create($allFields);
            $this->assessmentService->createCriteriaAssessmentInstance($assessment);




            $action_name = LogType::actions["create_new_assessment"];
            $log_parameters = array(
                array(
                    'parameter_name' => LogType::assessment_id,
                    'parameter_value' => $assessment->id,
                ),
                array(
                    'parameter_name' => LogType::assessment_name_en,
                    'parameter_value' => $allFields['name:en'],
                ),
                array(
                    'parameter_name' => LogType::assessment_name_ar,
                    'parameter_value' => $allFields['name:ar'],
                ),
            );

            $this->logsService->create_logs($action_name, $log_parameters);

            return ApiClient::respondSuccess(__('assessments.creation.success'), $assessment);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, __('assessments.creation.failed'), $e->getMessage());
        }
    }

    /**
     * Get all pillars associated to an Assessment
     * @param Request $request
     * @param Assessment $assessment Assessment Object
     * @return Response|ResponseFactory
     */
    public function getAssessmentPillars(Request $request, Assessment $assessment): Response|ResponseFactory
    {
        /*$headerAuthorizedUser = User::where('last_token',($request->header('Authorization')))->first();
        $currentUser = auth('api')->user()!= null? auth('api')->user():$headerAuthorizedUser;*/
        try {
            //  ApiClient::validateUserCan($currentUser,'view', $assessment);
            $pillars = $this->assessmentService->getAssessmentPillars($assessment);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, __('assessments.pillars.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('assessments.pillars.success'), compact('pillars'));
    }

    /**
     * Get available assessment evaluation types.
     * @return Response|ResponseFactory
     */
    public function getAssessmentTypes(): Response|ResponseFactory
    {
        try {
            $types = $this->assessmentService->getAssessmentTypes();
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('assessments.types.failed'), $e);
        }
        return ApiClient::respondSuccess(__('assessments.types.success'), compact('types'));
    }

    /**
     * remove assessment
     * @param int $assessmentID
     * @return ResponseFactory|Response
     */
    public function destroy(int $assessmentID): Response|ResponseFactory
    {
        try {
            //get assessment details
            $assessment = $this->assessmentService->findOne("id", $assessmentID);
            //ApiClient::validateUserCan('delete', $assessment);
            if ($this->assessmentService->isAssessmentInCampaign($assessment)) {
                return ApiClient::respondError(500, "You can't remove assessment which is already in campaign!");
            }

            try {
                $this->assessmentService->destroy($assessment);
                return ApiClient::respondSuccess(__('assessments.delete.success'));
            } catch (Exception $e) {
                return ApiClient::respondError(500, __('assessments.delete.failed'), $e->getMessage());
            }
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
        }
    }

    /**
     * Edit assessment
     * @param CreateRequest $request
     * @param int $assessmentId
     * @return ResponseFactory|Response
     */
    public function update(CreateRequest $request, int $assessmentId): Response|ResponseFactory
    {
        try {
            $requestData = $request->all();
            $old_assessment = $this->assessmentService->findOne("id", $assessmentId);
            //ApiClient::validateUserCan('update', $old_assessment);


            $assessment = $this->assessmentService->edit($requestData, $assessmentId);
            $new_assessment = $this->assessmentService->findOne("id", $assessmentId);

            CriteriaAssessment::whereAssessmentId($assessmentId)->delete();
            $this->assessmentService->createCriteriaAssessmentInstance($new_assessment);

            $log_parameters = [
                [
                    'parameter_name' => LogType::assessment_id,
                    'parameter_value' => $assessment->id,
                ],
                [
                    'parameter_name' => LogType::assessment_name_en,
                    'parameter_value' => $assessment->translate('en')->name,
                ],
                [
                    'parameter_name' => LogType::assessment_name_ar,
                    'parameter_value' => $assessment->translate('ar')->name,
                ],
            ];

            $this->logsService->create_logs(LogType::actions["edit_assessment"], $log_parameters);
            return ApiClient::respondSuccess(__('assessments.edit.success'), compact('assessment'));
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, __('assessments.edit.failed'), $e->getMessage());
        }
    }

    public function hasSevedStageRating($stage = null, $campaign_id, $entity_id)
    {
        return Rating::whereRateType($stage)->whereCampaignId($campaign_id)->whereEntityId($entity_id)->exists();
    }

    /**
     * view assessment based on the role
     * @param int $assessmentID
     * @param ViewRequest $request
     * @return ResponseFactory|Response
     */
    public function show(int $assessmentID, ViewRequest $request): Response|ResponseFactory
    {
        $requestData = $request->only(['campaign_id', 'entity_id', 'stage']);
        $campaignID = $requestData['campaign_id'];
        $entityID = $requestData['entity_id'];
        $stage = $requestData['stage'] ?? '';
        $request_stage = $requestData['stage'] ?? '';


        $output = [];



        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            $headerAuthorizedUser = User::where('last_token', ($request->header('Authorization')))->first();
            $currentUser = $headerAuthorizedUser;
        }

        if ($currentUser === null) {
            return ApiClient::respondError(400, "Unauthorized");
        }

        try {
            $campaign = $this->campaignService->find($campaignID);
            $entity = $this->entityService->get($entityID);
            $assessment = $this->assessmentService->findOneByID($assessmentID);


            $submitted = $campaign->getCampaignAllStages($entityID, $currentUser);

            $output['submitted'] = $submitted;
            $output['campaign'] = $campaign->toArray();

            // Atheer            
            $current_stage = $campaign->getCampaignStage($entity->id, $currentUser) + 1;
            $output['readonly'] = $this->campaignService->disabledCampaign($campaign, $entity, $currentUser);

            if (isset($stage) && $stage != '') {
                $output['readonly']['current_stage'] = (int) $stage;
            } else {
                $stage = $campaign->getCampaignStage($entity->id, $currentUser) + 1;
            }

            // atheer
            $stage = $this->getAdjustedStage($stage, $currentUser, $campaignID, $entityID);

            $output['submitted']['selected_stage'] = $stage;


            $selfRatings = [];

            if ($currentUser->isEntityUser()) {
                $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [], $currentUser->id);
                $ratingsNew = $this->ratingService->getCampaignEntityRatingsNew($campaign->id, $entity->id);
            } else if ($currentUser->isEntityCoordinator()) {
                $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id);
                $ratingsNew = $this->ratingService->getCampaignEntityRatingsNew($campaign->id, $entity->id);
            } else if ($currentUser->isAssessor()) {
                $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [], $currentUser->id);
                $ratingsNew = $this->ratingService->getCampaignEntityRatingsNew($campaign->id, $entity->id);
                $selfRatings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [1]);
            } else if ($currentUser->isAdvisor()) {
                $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id);
                $ratingsNew = $this->ratingService->getCampaignEntityRatingsNew($campaign->id, $entity->id);
                $selfRatings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [1]);
            } else if ($currentUser->isMasterAssessor()) {
                $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id);
                $ratingsNew = $this->ratingService->getCampaignEntityRatingsNew($campaign->id, $entity->id);
                $selfRatings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [1]);
            }

            $questions_answered = $this->ratingService->isUserAnsweredCampaignEntity($campaign, $entity, $currentUser);
            if (!empty($ratings)) {
                $ratings = $ratings['byquestion'];
                $ratingsNew = $ratingsNew['byquestion'];
            }
            if (!empty($selfRatings)) {
                $selfRatings = $selfRatings['byquestion'];
            }
            $output['questions_number'] = $questions_answered;
            $output['answered'] = false;
            $hasEvidences = false;



            //get assessment type for this entity in the campaign
            $entityWithInduction = $campaign->getInductionDetails($entityID)->get()->first();
            // $output['assessment_type'] = (!empty($entityWithInduction)) ? $entityWithInduction->pivot->assessment_type : -1;
            $output['assessment_type'] = $assessment->assessment_type; //(!empty($entityWithInduction)) ? $entityWithInduction->pivot->assessment_type : -1;
            $output['assessment_year'] = $assessment->assessment_year;
            // $output['services'] = $assessment->services; //$this->getAssessmentServices($assessment,$campaignID,$entityID);
            $output['services'] = $this->getAssessmentServices($assessment, $campaignID, $entityID, $stage);


            //get assessment details
            $output['id'] = $assessment->id;
            $output['name'] = $assessment->name;
            $output['translations'] = $assessment->translations;

            $assessment_comment = AssessmentComment::whereAssessmentId($assessment->id)->whereCampaignId($campaign->id)->whereEntityId($entityID)->whereRateType($stage)->first();
            $output['assessment_current_capablities'] = $assessment_comment->current_capablities ?? '';
            $output['assessment_improvement_plan'] = $assessment_comment->improvement_plan ?? '';
            $output['assessment_score'] = $assessment_comment->score ?? '';
            $output['assessment_executive_position'] = $assessment_comment->executive_position ?? '';
            $output['assessment_next_step'] = $assessment_comment->next_step ?? '';


            $output['stage_persantage'] = $this->campaignService->getStagePersantage($campaign, $entity, ($request_stage) ?? $stage);


            $assessment_executive_manger_comment = AssessmentComment::whereAssessmentId($assessment->id)->whereCampaignId($campaign->id)->whereEntityId($entityID)->where('executive_manger_comment', '!=', '')->first();

            $output['assessment_executive_manger_comment'] = $assessment_executive_manger_comment->executive_manger_comment ?? '';
            $output['assessment_executive_manger_approval'] = $assessment_executive_manger_comment->executive_manger_approval ?? '';

            $assessment_quality_comment = AssessmentComment::whereAssessmentId($assessment->id)->whereCampaignId($campaign->id)->whereEntityId($entityID)->where('quality_comment', '!=', '')->first();
            $output['assessment_quality_comment'] = $assessment_quality_comment->quality_comment ?? '';

            //get skip advisor status and reason
            $output['skip_advisor_status'] = (!empty($entityWithInduction)) ? $entityWithInduction->pivot->skip_status : 0;
            $output['skip_advisor_reason'] = (!empty($entityWithInduction)) ? $entityWithInduction->pivot->skip_reason : "";

            if ($output['assessment_type'] == 2 && $output['submitted']['current_stage'] == 6) {
                $output['readonly']['current_stage'] = 1;
            }

            //get assessment pillars
            $pillars = $this->assessmentService->getAssessmentPillars($assessment, $campaign, $currentUser, $entity);
            $output['pillars'] = [];

            $pillars_scores = [];
            foreach ($pillars as $pillar) {
                $evidences = $this->campaignService->getCampaginEntityEvidencesPerPillars($campaign, $entity, $pillar, $request_stage);
                if (count($evidences) > 0) {
                    $hasEvidences = $this->evidenceService->userHasEvidences($currentUser, $campaign, $entity);
                }
                $pillarRatings = $this->ratingService->getPillarRatings($campaignID, $entityID, $pillar->id);
                $pillarRatingsNew = $this->ratingService->getPillarRatingsNew($campaignID, $entityID, $pillar->id, $stage);

                $pillar_key_strengths = PillarComment::where('assessment_id', $assessment->id)
                    ->where('pillar_id', $pillar->id)
                    ->where('campaign_id', $campaign->id)
                    ->where('entity_id', $entity->id)
                    ->where('key_strengths', '!=', null)
                    ->whereRateType($stage)
                    ->pluck('key_strengths')
                    ->first();
                $pillar_key_improvement = PillarComment::where('assessment_id', $assessment->id)
                    ->where('pillar_id', $pillar->id)
                    ->where('campaign_id', $campaign->id)
                    ->where('entity_id', $entity->id)
                    ->where('key_improvement', '!=', null)
                    ->whereRateType($stage)
                    ->pluck('key_improvement')
                    ->first();

                $onePillar = [
                    'id' => $pillar->id,
                    'name' => $pillar->name,
                    'description' => $pillar->description,
                    'evidences' => $evidences,
                    'pillar_key_strengths' => $pillar_key_strengths,
                    'pillar_key_improvement' => $pillar_key_improvement,
                    'translations' => $pillar->translations,
                    'score' => [
                        'self' => round($pillarRatings->self_score, 2),
                        'assessor' => round($pillarRatings->assessor_score, 2)
                    ]

                ];

                if (!$campaign->isOldCampaign()) {
                    $onePillar['score']['assessor'] = $pillarRatingsNew;
                }

                PillarComment::where('campaign_id', $campaign->id)
                    ->where('pillar_id', $pillar->id)->where('rate_type', $stage)
                    ->update(['score' => $onePillar['score']['assessor']]);
                $pillars_scores[$pillar->id] = $onePillar['score']['assessor'];

                //get pillar sections
                $sections = $this->pillarService->getPillarSections($pillar);
                $onePillar['sections'] = [];
                foreach ($sections as $section) {
                    $assessor_comments = $section->comments($campaignID, $entityID, RatingType::ASSESSOR)->get()->first();
                    $advisor_comments = $section->comments($campaignID, $entityID, RatingType::ADVISOR)->get()->first();
                    $masterAssessor_comments = $section->comments($campaignID, $entityID, RatingType::MATURITY_OLD)->get()->first();

                    $sectionRatings = $this->ratingService->getSectionRatings($campaignID, $entityID, $section->id);
                    $sectionRatingsNew = $this->ratingService->getSectionRatingsNew($campaignID, $entityID, $section->id, $stage);

                    $oneSection = [
                        'id' => $section->id,
                        'name' => $section->name,
                        'description' => $section->description,
                        'translations' => $section->translations,
                        'comments' => [
                            'assessor' => [
                                'improvement_plan' => $assessor_comments->improvement_plan ?? '',
                                'analysis_comment' => $assessor_comments->analysis_comment ?? ''
                            ],
                            'advisor' => [
                                'improvement_plan' => $advisor_comments->improvement_plan ?? '',
                                'analysis_comment' => $advisor_comments->analysis_comment ?? ''
                            ],
                            'master_assessor' => [
                                'improvement_plan' => $masterAssessor_comments->improvement_plan ?? '',
                                'analysis_comment' => $masterAssessor_comments->analysis_comment ?? ''
                            ],
                        ],
                        'score' => [
                            'self' => round($sectionRatings->self_score, 2),
                            'assessor' => round($sectionRatings->assessor_score, 2),
                            'stage_score' => round($sectionRatingsNew, 2)
                        ]
                    ];

                    if (!$campaign->isOldCampaign()) {
                        $oneSection['score']['assessor'] = round($sectionRatingsNew, 2);
                    }

                    CommentSection::where('campaign_id', $campaignID)
                        ->where('section_id', $section->id)->where('rate_type', $stage)
                        ->update(['score' => $oneSection['score']['assessor']]);


                    //get section questions
                    $oneSection['questions'] = [];
                    $questions = $this->sectionService->getSectionQuestions($section);



                    foreach ($questions as $question) {

                        $advisor_stage = -1;
                        if (isset($requestData['stage'])) {
                            if (($requestData['stage'] == 5 || $requestData['stage'] == 4) || ($current_stage == 5 || $current_stage == 4)) {
                                $advisor_stage = 5;
                            }

                            if ($requestData['stage'] == 7 || $requestData['stage'] == 8 || $requestData['stage'] == 9 || $requestData['stage'] == 10) {
                                $advisor_stage = 8;
                            }
                        } elseif ($current_stage == 7 || $current_stage == 8 || $current_stage == 9 || $current_stage == 10) {
                            $advisor_stage = 8;
                        } elseif ($current_stage == 5 || $current_stage == 4) {
                            $advisor_stage = 5;
                        }


                        $maturity_stage = -1;

                        if (isset($requestData['stage'])) {
                            if ($requestData['stage'] == 7 || $requestData['stage'] == 8 || $requestData['stage'] == 9 || $requestData['stage'] == 10) {
                                $maturity_stage = 9;
                            }
                        } elseif ($current_stage == 7 || $current_stage == 8 || $current_stage == 9 || $current_stage == 10) {
                            // $maturity_stage = 7;
                            $maturity_stage = 9;
                        }


                        $questionـevidences = $this->campaignService->getCampaginEntityEvidencesPerPillars($campaign, $entity, $question, $request_stage);

                        $questionCriterias = $this->assessmentService->getQuessionCriteriaGrouped($campaignID, $entityID, $question, $stage);

                        $questionComments = $this->assessmentService->getQuestionComments($campaignID, $entityID, $question->id, null)->sortBy('created_at');

                        $lastQuestionComment = null;
                        foreach ($questionComments as $key => $comment) {
                            $rt = $comment->user->role_id;
                            $ur = $currentUser->role_id;

                            if (!$comment->submitted_at && $rt == $ur) {
                                $lastQuestionComment = $comment;
                                $questionComments->forget($key);
                                break;
                            }
                        }
                        $questionComments = $questionComments->values();

                        $not_applicable = CriteriaRate::whereHas('rate', function ($query) use ($campaignID, $entityID, $question, $stage) {
                            $query->where('campaign_id', $campaignID)
                                ->where('entity_id', $entityID)
                                ->where('question_id', $question->id)
                                ->where('rate_type', $stage);
                        })
                            ->where('criteria_code', '0')->exists();

                        $oneQuestion = [
                            'id' => $question->id,
                            'question' => $question->question_text,
                            'question_code' => $question->code,
                            'description' => $question->description,
                            'criterias' => $questionCriterias,
                            'evidences' => $questionـevidences,
                            'not_applicable' => $not_applicable,
                            'translations' => $question->translations,
                            'questionComments' => $questionComments,
                            'lastQuestionComment' => $lastQuestionComment?->comment
                        ];






                        $skippedStagesData = $campaign->SubmittedCampaigns()
                            ->where('entity_id', $entity->id)
                            ->where('skip_status', 1)
                            ->where('type', 1)
                            ->first();

                        $finalRatings = [
                            'self' => ($skippedStagesData) ? 'تم التخطي' : ($selfRatings[$question->id][RatingType::SELF] ?? -1),
                            'assessor' => ($ratings[$question->id][$stage]) ?? -1,
                            'advisor' => ($ratingsNew[$question->id][$advisor_stage]) ?? -1,
                            'maturity' => ($ratingsNew[$question->id][$maturity_stage]) ?? -1,
                            'advisor_stage' => $advisor_stage,
                        ];

                        $stagesRate = [
                            '1' => ($selfRatings[$question->id][1]) ?? -1,
                            '2' => ($ratings[$question->id][2]) ?? -1,
                            '3' => ($ratings[$question->id][3]) ?? -1,
                            '4' => ($ratings[$question->id][4]) ?? -1,
                            '5' => ($ratings[$question->id][5]) ?? -1,
                            '6' => ($ratings[$question->id][6]) ?? -1,
                            '7' => ($ratings[$question->id][7]) ?? -1,
                            '8' => ($ratings[$question->id][8]) ?? -1,
                            '9' => ($ratings[$question->id][9]) ?? -1,
                            '10' => ($ratings[$question->id][10]) ?? -1
                        ];

                        //todo delete-----------
                        if (isset($ratings[$question->id])) {
                            foreach ($ratings[$question->id] as $rate_type => $score) {
                                if ($score > 0) {
                                    switch ($rate_type) {
                                        case RatingType::SELF:
                                            // $finalRatings['self'] = $score;
                                            break;
                                        case RatingType::ASSESSOR:
                                            // $finalRatings['assessor'] = $score;
                                            break;
                                        case RatingType::ADVISOR:
                                            // $finalRatings['advisor'] = $score;
                                            break;
                                        case RatingType::MATURITY:
                                            // $finalRatings['maturity'] = $score;
                                            break;
                                    }
                                }
                            }
                        }
                        //todo delete-----------

                        $oneQuestion['ratings'] = $finalRatings;
                        $oneQuestion['stages_rate'] = $stagesRate;

                        //assessor comment over question
                        if ($currentUser->isAssessor() || $currentUser->isMasterAssessor() || $currentUser->isAdvisor()) {



                            if ($campaign->isOldCampaign()) {
                                $assessor_question_comment = $question->typeRating($campaignID, $entityID, RatingType::ASSESSOR)->get()->first();
                                $advisor_question_comment = $question->typeRating($campaignID, $entityID, RatingType::ADVISOR)->get()->first();
                                $masterAssessor_question_comment = $question->typeRating($campaignID, $entityID, RatingType::MATURITY_OLD)->get()->first();
                            } else {
                                $assessor_question_comment = $question->typeRating($campaignID, $entityID, $stage)->get()->first();
                                $advisor_question_comment = $question->typeRating($campaignID, $entityID, $advisor_stage)->get()->first();
                                $quality_question_comment = $question->typeRating($campaignID, $entityID, $advisor_stage)->get()->first();
                                $masterAssessor_question_comment = $question->typeRating($campaignID, $entityID, $maturity_stage)->get()->first();
                            }
                            $strength_rate = RateStrengthPoint::with('rate')->whereHas('rate', function ($query) use ($campaignID, $entityID, $question, $stage) {
                                $query->where('campaign_id', $campaignID)
                                    ->where('entity_id', $entityID)
                                    ->where('question_id', $question->id)
                                    ->where('rate_type', $stage);
                            })->get();


                            $oneQuestion["strength_points"] = array_values($strength_rate->where('type', 'strength')->where('category', 'normal')->toArray());
                            $oneQuestion["improve_plan"] = array_values($strength_rate->where('type', 'improvement')->where('category', 'normal')->toArray());

                            $oneQuestion["partial_strength_points"]     = array_values($strength_rate->where('type', 'strength')->where('category', 'partial')->toArray());
                            $oneQuestion["partial_improve_plan"]        = array_values($strength_rate->where('type', 'improvement')->where('category', 'partial')->toArray());

                            $questionCode = $oneQuestion['question_code'] ?? $this->reportService->getQuestionCode($oneQuestion['question']);
                            $all_partial_strength_criterias = $this->assessmentService->getQuestionCriterias($questionCode, 'Partial')->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();
                            $all_partial_improve_criterias = $this->assessmentService->getQuestionCriterias($questionCode, 'Partial', 'QUESTION_IMPROVEMENT_PLAN')->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();

                            $partial_strength_codes = [];
                            $partial_improve_plan_codes = [];

                            $strength_points = [];
                            foreach ($oneQuestion['strength_points'] as  $item) {
                                $strength_points[] = [
                                    $item["criteria_code"] => $item['answer'],
                                ];
                            }

                            $improve_plan = [];
                            foreach ($oneQuestion['improve_plan'] as  $item) {
                                $improve_plan[] = [
                                    $item["criteria_code"] => $item['answer'],
                                ];
                            }


                            foreach ($oneQuestion["partial_strength_points"] as $item) {
                                $partial_strength_codes[$item["criteria_code"]] = [
                                    $item["id"],
                                    $item["answer"]
                                ];
                            }

                            foreach ($oneQuestion["partial_improve_plan"] as $item) {
                                $partial_improve_plan_codes[$item["criteria_code"]] = [
                                    $item["id"],
                                    $item["answer"]
                                ];
                            }

                            $partial_strength_criterias = [];
                            foreach ($all_partial_strength_criterias as $code => $title) {
                                $is_in = isset($partial_strength_codes[$code]);
                                $partial_strength_criterias[] = [
                                    $code => ($is_in) ? $partial_strength_codes[$code][1] : $title,
                                    'selected' => $is_in,
                                    'id' => ($is_in) ? $partial_strength_codes[$code][0] : ''
                                ];
                            }

                            $partial_improve_plan_criterias = [];
                            foreach ($all_partial_improve_criterias as $code => $title) {
                                $is_in = isset($partial_improve_plan_codes[$code]);
                                $partial_improve_plan_criterias[] = [
                                    $code => ($is_in) ? $partial_improve_plan_codes[$code][1] : $title,
                                    'selected' => $is_in,
                                    'id' => ($is_in) ? $partial_improve_plan_codes[$code][0] : ''
                                ];
                            }
                            $oneQuestion['strength_points'] = $strength_points;
                            $oneQuestion['improve_plan'] = $improve_plan;

                            $oneQuestion["partial_strength_points"]  = $partial_strength_criterias;
                            $oneQuestion["partial_improve_plan"]  = $partial_improve_plan_criterias;

                            $oneQuestion['comments'] = [
                                'assessor' => [
                                    'analysis_comment' => (!empty($assessor_question_comment) && !is_null($assessor_question_comment->assessor_comment)) ? $assessor_question_comment->assessor_comment : '',
                                    'analysis_comment2' => (!empty($assessor_question_comment) && !is_null($assessor_question_comment->assessor_comment2)) ? $assessor_question_comment->assessor_comment2 : '',

                                    'visit_questions' => (!empty($assessor_question_comment) && !is_null($assessor_question_comment->visit_questions)) ? $assessor_question_comment->visit_questions : '',
                                    'most_views' => (!empty($assessor_question_comment) && !is_null($assessor_question_comment->most_views)) ? $assessor_question_comment->most_views : '',



                                ],
                                'advisor' => [
                                    'analysis_comment' => (!empty($advisor_question_comment) && !is_null($advisor_question_comment->assessor_comment)) ? $advisor_question_comment->assessor_comment : '',

                                    'quality_comment' => (!empty($quality_question_comment) && !is_null($quality_question_comment->quality_comment)) ? $quality_question_comment->quality_comment : '',
                                    'quality_approval' => (!empty($quality_question_comment) && !is_null($quality_question_comment->quality_approval)) ? (($quality_question_comment->quality_approval == '') ? -1 : (int) $quality_question_comment->quality_approval) : -1,

                                ],
                                'master_assessor' => [
                                    'analysis_comment' => (!empty($masterAssessor_question_comment) && !is_null($masterAssessor_question_comment->assessor_comment)) ? $masterAssessor_question_comment->assessor_comment : '',

                                    'master_assessor_comment' => (!empty($masterAssessor_question_comment) && !is_null($masterAssessor_question_comment->master_assessor_comment)) ? $masterAssessor_question_comment->master_assessor_comment : '',
                                    'master_assessor_approval' => (!empty($masterAssessor_question_comment) && !is_null($masterAssessor_question_comment->master_assessor_approval)) ? (($masterAssessor_question_comment->master_assessor_approval == '') ? -1 : (int) $masterAssessor_question_comment->master_assessor_approval) : -1,
                                ],
                            ];
                        }



                        $oneSection['questions'][] = $oneQuestion;
                    }

                    $onePillar['sections'][] = $oneSection;
                }
                $output['pillars'][] = $onePillar;
            }


            $avg_score = array_sum($pillars_scores) / count($pillars_scores);

            AssessmentComment::where('campaign_id', $campaign->id)
                ->where('assessment_id', $assessment->id)->where('rate_type', $stage)
                ->update(['score' => $avg_score]);



            if ($questions_answered > 0 || $hasEvidences || $campaign->status == 0) {
                $output['answered'] = true;
            }

            // if ($stage == 2 || $stage == 5) {
            //     $the_stage = $stage + 1;

            $self_assessment_duration_based_stage = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)->where('entity_id', $entity->id)->where('stage', $current_stage)->first()['self_assessment_duration'] ?? 0;
            if (!$self_assessment_duration_based_stage) {
                $max_stage = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)
                    ->where('entity_id', $entity->id)
                    ->max('stage');

                $self_assessment_duration_based_stage = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)
                    ->where('entity_id', $entity->id)
                    ->where('stage', $max_stage)
                    ->value('self_assessment_duration') ?? 0;
            }

            if ($self_assessment_duration_based_stage) {
                $output['campaign']['self_assessment_duration'] = $self_assessment_duration_based_stage;
                $output['campaign']['self_end_date'] =   (\Carbon\Carbon::parse($campaign->start_date))->addDays($self_assessment_duration_based_stage)->subDay()->format('Y-m-d');
            }


            $output['entity_code'] = $entity->code;
            return ApiClient::respondSuccess("", $output);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
        }
    }


    public function getLastAdvisorCommentStage($campaign_id, $entity_id, $question_id): int
    {
        $maxRate = Rating::where('quality_approval', '!=', -1)
            ->where('campaign_id', $campaign_id)
            ->where('entity_id', $entity_id)
            ->where('question_id', $question_id)
            ->where(function ($q) {
                $q->where('quality_comment', '!=', '')
                    ->orWhere('quality_approval', '!=', '');
            })
            ->max('rate_type');

        return (int) $maxRate;
    }


    // public function getQuessionCriteriaGrouped2($campaign_id,$entity_id,$question) {
    //     $questionCriterias = $this->assessmentService->getQuestionCriterias($question->code);
    //     $null_Criteria = $questionCriterias->whereNull('CRITERIA_INSTEAD')->pluck('CRITERIA_ID')->toArray();

    //     $theCriterias=Criteria::whereIn('CRITERIA_ID',$null_Criteria)->get()->map(function ($item) use($campaign_id,$entity_id){
    //         $selected = Rating::whereCampaignId($campaign_id)->whereEntityId($entity_id)->whereHas('CriteriaRates',function($q) use($item){
    //             $q->where('criteria_code', $item->CRITERIA_CD);
    //         })->exists();
    //         $item['selected'] = $selected;
    //         return $item;
    //     });

    //     $theCriterias= CriteriaResource::collection($theCriterias);

    //     $inestead_wrapers= $questionCriterias->whereNotNull('CRITERIA_INSTEAD')->pluck('CRITERIA_INSTEAD')->unique()->toArray();

    //     foreach ($inestead_wrapers as $wraper) {


    //         $theCriterias2 = Criteria::where('CRITERIA_INSTEAD',$wraper)->get()->map(function ($item) use($campaign_id,$entity_id){
    //             $selected = Rating::whereCampaignId($campaign_id)->whereEntityId($entity_id)->whereHas('CriteriaRates',function($q) use($item){
    //                 $q->where('criteria_code', $item->CRITERIA_CD);
    //             })->exists();
    //             $item['selected'] = $selected;
    //             return $item;
    //         });

    //         $theCriterias[] = CriteriaResource::collection($theCriterias2);
    //     }

    //     return $theCriterias;
    // }


    /**
     * get assessment details that used in edit assessment
     * @param Assessment $assessment
     * @return ResponseFactory|Response
     */
    public function details(Assessment $assessment): Response|ResponseFactory
    {
        try {
            // ApiClient::validateUserCan('view', $assessment);
            $output = $this->assessmentService->details($assessment);
            return ApiClient::respondSuccess("", $output);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
        }
    }

    /**
     * get assessment details that used in edit assessment
     * @param Assessment $assessment
     * @return ResponseFactory|Response
     */
    public function clone(Assessment $assessment): Response|ResponseFactory
    {
        try {
            // ApiClient::validateUserCan('view', $assessment);
            $output = $this->assessmentService->details($assessment);
            $body = $this->getAssessmentDetailsForClone($output);

            $request = Request::create('/api/v1/assessments', 'POST', $body);
            $response = app()->handle($request);

            return ApiClient::respondSuccess("", $response);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
        }
    }

    public function getAssessmentDetailsForClone($data)
    {
        $name =  $data['translations'][0]['name'];
        if (str_contains($name, ' - (')) {
            $name = trim(explode("- (", $name)[0]);
        }

        $count = DB::table('assessment_translations')->where('name', 'LIKE', "{$name}%")->count();
        $output = [];

        $count += 1;
        $output['name:ar'] = $name . " - ($count)";
        $output['name:en'] = $data['translations'][1]['name'];

        $output['assessment_type'] = $data['assessment_type'];
        $output['assessment_year'] = $data['assessment_year'];
        $output['services'] = $data['services']->pluck('id')->toArray();


        $output['pillars'] = [];
        foreach ($data['pillars'] as $pillar) {
            $onePillar = [
                'name:en' => $pillar['translations'][1]['name'],
                'name:ar' => $pillar['translations'][0]['name'],
                'description:ar' => $pillar['translations'][0]['description'],
                'description:en' => $pillar['translations'][1]['description']
            ];

            $onePillar['evidences'] = [];
            foreach ($pillar['evidences'] as $evidence) {
                $onePillar['evidences'][] = [
                    'name:en' => $evidence['translations'][1]['name'],
                    'name:ar' => $evidence['translations'][0]['name'],
                    'description:ar' => $evidence['translations'][0]['description'],
                    'description:en' => $evidence['translations'][1]['description']
                ];
            }

            //get pillar sections
            $onePillar['sections'] = [];
            foreach ($pillar['sections'] as $section) {
                $oneSection = [
                    'name:en' => $section['translations'][1]['name'],
                    'name:ar' => $section['translations'][0]['name'],
                    'description:ar' => $section['translations'][0]['description'],
                    'description:en' => $section['translations'][1]['description']
                ];

                //get section questions
                $oneSection['questions'] = [];
                $questions = $section['questions'];
                foreach ($questions as $question) {
                    $oneQuestion = [
                        'title:en' => $question['translations'][1]['title'],
                        'title:ar' => $question['translations'][0]['title'],
                        'question:en' => $question['translations'][1]['question_text'],
                        'question:ar' => $question['translations'][0]['question_text'],
                        'description:ar' => $question['translations'][0]['description'],
                        'description:en' =>  $question['translations'][1]['description'],
                        'code' => $question['code'],
                        'weight' => $question['weight']
                    ];

                    $oneQuestion['evidences'] = [];
                    foreach ($question['evidences'] as $evidence) {
                        $oneQuestion['evidences'][] = [
                            'name:en' => $evidence['translations'][1]['name'],
                            'name:ar' => $evidence['translations'][0]['name'],
                            'description:ar' => $evidence['translations'][0]['description'],
                            'description:en' => $evidence['translations'][1]['description']
                        ];
                    }


                    $oneSection['questions'][] = $oneQuestion;
                }

                $onePillar['sections'][] = $oneSection;
            }
            $output['pillars'][] = $onePillar;
        }

        return $output;
    }

    /**
     * Save/Submit assessment answers based on the role
     * @param int $assessmentID
     * @param SaveRatingRequest $request
     * @param NotificationService $notificationService
     * @return ResponseFactory|Response
     */
    public function saveRating(int $assessmentID, SaveRatingRequest $request, NotificationService $notificationService): Response|ResponseFactory
    {
        $requestData = $request->only([
            'campaign_id',
            'entity_id',
            'ratings',
            'exit',
            'analysis_comments',
            'improvement_plans',
            'section_analysis_comments',
            'assessment_current_capablities',
            'assessment_improvement_plan',
            'assessment_score',
            'assessment_executive_position',
            'assessment_next_step',
            'assessment_executive_manger_comment',
            'assessment_executive_manger_approval',
            'assessment_quality_comment',
            'pillar_key_strengths',
            'pillar_key_improvement',
            'services',
        ]);


        $campaign = $this->campaignService->find($requestData['campaign_id']);
        $requestData['campaign'] = $campaign;
        $entity = $this->entityService->get($requestData['entity_id']);

        $assessment = $this->assessmentService->findOneByID($assessmentID);
        $requestData['assessment_id'] = $assessment->id;


        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            $users = User::where('last_token', ($request->header('Authorization')));
            $currentUser = $users->first();
        }

        if ($currentUser === null) {
            return ApiClient::respondError(400, "Unauthorized");
        }

        $log_parameters = array(
            array(
                'parameter_name' => LogType::entity_id,
                'parameter_value' => $entity->id,
            ),
            array(
                'parameter_name' => LogType::entity_name_ar,
                'parameter_value' => $entity->translate('ar')->name,
            ),
            array(
                'parameter_name' => LogType::entity_name_en,
                'parameter_value' => $entity->translate('en')->name,
            ),
            array(
                'parameter_name' => LogType::campaign_id,
                'parameter_value' => $campaign->id,
            ),
            array(
                'parameter_name' => LogType::campaign_name_ar,
                'parameter_value' => $campaign->translate('ar')->name,
            ),
            array(
                'parameter_name' => LogType::campaign_name_en,
                'parameter_value' => $campaign->translate('en')->name,
            ),
            array(
                'parameter_name' => LogType::assessment_id,
                'parameter_value' => $assessmentID,
            ),
            array(
                'parameter_name' => LogType::assessment_name_en,
                'parameter_value' => $assessment->translate('en')->name,
            ),
            array(
                'parameter_name' => LogType::assessment_name_ar,
                'parameter_value' => $assessment->translate('ar')->name,
            ),
            array(
                'parameter_name' => LogType::role_name_en,
                'parameter_value' => $currentUser->role->translate('en')->name,
            ),
            array(
                'parameter_name' => LogType::role_name_ar,
                'parameter_value' => $currentUser->role->translate('ar')->name,
            )
        );

        try {
            //  ApiClient::validateUserCan('viewCampaignEntityAssessment', $assessment, $campaign, $entity);
            //save ratings
            $this->ratingService->create($requestData);


            if (array_key_exists("exit", $requestData) && $requestData['exit']) {
                $currentUser = auth('api')->user();
                $campaign = $this->campaignService->find($requestData['campaign_id']);
                $entity = $this->entityService->get($requestData['entity_id']);
                $assessment_type = $this->campaignService->getAssessmentType($campaign, $entity);


                if ($currentUser->isMasterAssessor() && $assessment_type == AssessmentType::DEEP_DIVE) {
                    //send DD report


                    $fileName = $this->reportService->processMaturityAssessmentPDF($campaign, $entity, true);
                    $token = $this->reportService->createFileToken($fileName);
                    $url = route('getFile', [$fileName, $token]);

                    //executive summary report on email to MA
                    //$ex_filename = $this->reportService->processExecutiveSummaryPDF($campaign, $entity);
                    //$ex_token = $this->reportService->createFileToken($ex_filename);
                    //$ex_url = route('getFile', [$ex_filename, $ex_token]);

                    error_log("ffff");
                    $entity->entityCoordinator->notify(new MASubmitAssessment($url));

                    $lastScore = $this->reportService->getLastScore($campaign, $entity, $assessment_type);

                    //update campaign_entity finished_at AND finished_score
                    $this->campaignService->saveInductionDetails($campaign, $entity, ['finished_at' => date("Y-m-d h:i:s", time()), 'finished_score' => $lastScore]);

                    //add last score to logs
                    $log_parameters[] = array(
                        'parameter_name' => LogType::campaign_at_last,
                        'parameter_value' => 1
                    );
                    $log_parameters[] = array(
                        'parameter_name' => LogType::campaign_last_score,
                        'parameter_value' => $lastScore
                    );
                    $log_parameters[] = array(
                        'parameter_name' => LogType::user_name,
                        'parameter_value' => $currentUser->first_name . " " . $currentUser->last_name
                    );
                    $log_parameters[] = array(
                        'parameter_name' => LogType::type_ar,
                        'parameter_value' => trans('assessmentType.DEEP_DIVE', [], 'ar')
                    );
                    $log_parameters[] = array(
                        'parameter_name' => LogType::type_en,
                        'parameter_value' => trans('assessmentType.DEEP_DIVE', [], 'en')
                    );
                }

                if ($currentUser->isAdvisor()) {
                    $notification_attrs = [
                        'campaign_id' => $campaign->id,
                        'entity_id' => $entity->id,
                        'user_id' => $currentUser->id,
                        'role_id' => Role::MASTER_ASSESSOR,
                        'type' => 1
                    ];
                    $notificationService->Create($notification_attrs);
                }

                if ($currentUser->isAssessor()) {
                    $notification_attrs = [
                        'campaign_id' => $campaign->id,
                        'entity_id' => $entity->id,
                        'user_id' => $currentUser->id,
                        'role_id' => Role::MASTER_ASSESSOR,
                        'type' => 2
                    ];
                    $notificationService->Create($notification_attrs);
                }

                //log: Submit Assessment
                $action_name = LogType::actions["submit_assessment"];
                $this->logsService->create_logs($action_name, $log_parameters);
                return ApiClient::respondSuccess(__('assessments.rating.exit'));
            }

            $action_name = LogType::actions["save_assessment"];
            $this->logsService->create_logs($action_name, $log_parameters);
            return ApiClient::respondSuccess(__('assessments.rating.success'));
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage(), __('assessments.rating.failed'));
        }
    }

    public  function getCriteriasRateFunction(Request $request)
    {
        $question = $request->input('question');


        $criterias = $request->input('criterias', []);

        $questionCode = $request->input('question_code') ?? $this->reportService->getQuestionCode($question);

        $rate =  $this->ratingService->getCriteriaRating($questionCode, $criterias);

        $strength_points = Criteria::whereIn('CRITERIA_CD', $criterias)
            ->where('STATUS', 'Completed')
            ->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')
            ->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')
            ->toArray();


        $all_improve_plan = app(assessmentService::class)->getQuestionImprovmentPlanCriterias($questionCode, $rate)->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();
        $improve_plan = array_diff_key($all_improve_plan, $strength_points);

        $all_partial_current_criterias = $this->assessmentService->getQuestionCriterias($questionCode, 'Partial')->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();
        $partial_current_criterias = array_diff_key($all_partial_current_criterias, $criterias);

        $all_partial_improve_criterias = $this->assessmentService->getQuestionCriterias($questionCode, 'Partial', 'QUESTION_IMPROVEMENT_PLAN')->pluck('CRITERIA_TITLE_AR', 'CRITERIA_CD')->toArray();
        $partial_improve_criterias = array_diff_key($all_partial_improve_criterias, $criterias);

        return ['rate' => $rate, 'strength_points' => $strength_points, 'improve_plan' => $improve_plan, 'partial_current' => $partial_current_criterias, 'partial_improve' => $partial_improve_criterias];
    }

    public  function getCriteriasRateFunctionNew(Request $request)
    {
        $question = $request->input('question');

        $assessment_id = $request->input('assessment_id');

        $criterias = $request->input('criterias', []);

        $questionCode = $request->input('question_code') ?? $this->reportService->getQuestionCode($question);

        $rate =  $this->ratingService->getCriteriaRatingNew($questionCode, $criterias, $assessment_id);

        $strength_points = CriteriaAssessment::whereIn('assessment_cd', $criterias)
            ->where('status', 'Completed')
            ->where('criteria_type', 'QUESTION_CURRENT_CAPABLITIES')
            ->pluck('criteria_title_ar', 'assessment_cd')
            ->toArray();


        $all_improve_plan = app(assessmentService::class)->getQuestionImprovmentPlanCriteriasNew($questionCode, $rate, $assessment_id)->pluck('criteria_title_ar', 'criteria_cd')->toArray();
        $improve_plan = array_diff_key($all_improve_plan, $strength_points);

        $all_partial_current_criterias = $this->assessmentService->getQuestionCriteriasNew($questionCode, $assessment_id, 'Partial')->pluck('criteria_title_ar', 'criteria_cd')->toArray();
        $partial_current_criterias = array_diff_key($all_partial_current_criterias, $criterias);

        $all_partial_improve_criterias = $this->assessmentService->getQuestionCriteriasNew($questionCode, $assessment_id, 'Partial', 'QUESTION_IMPROVEMENT_PLAN')->pluck('criteria_title_ar', 'criteria_cd')->toArray();
        $partial_improve_criterias = array_diff_key($all_partial_improve_criterias, $criterias);

        return ['rate' => $rate, 'strength_points' => $strength_points, 'improve_plan' => $improve_plan, 'partial_current' => $partial_current_criterias, 'partial_improve' => $partial_improve_criterias];
    }
    public function getCriteriasRate(Request $request)
    {
        $request->validate([
            // 'assessment_id' => 'required',
            'criterias' => 'required|array',
            'criterias.*' => 'string'
        ]);

        $assessment_id = $request->input('assessment_id');

        $new_assessment = CriteriaLevelAssessment::where('assessment_id', $assessment_id)->exists();

        if ($new_assessment) {
            $data = $this->getCriteriasRateFunctionNew($request);
        } else {
            $data = $this->getCriteriasRateFunction($request);
        }
        return ApiClient::respondSuccess(__('assessments.rating.success'), ["rate" => $data['rate'], "strength_points" => $data['strength_points'], "improve_plan" => $data['improve_plan'], "partial_current" => $data['partial_current'], "partial_improve" => $data['partial_improve']]);
    }

    /**
     * Save/Submit ratings for entity coordinator and entity user
     * @param SaveRatingRequestEC $request
     * @return ResponseFactory|Response
     * @throws Exception
     */
    public function entityCoordinatorSaveRating(SaveRatingRequestEC $request): Response|ResponseFactory
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            $headerAuthorizedUser = User::where('last_token', ($request->header('Authorization')))->first();
            $currentUser = $headerAuthorizedUser;
        }

        if ($currentUser === null) {
            return ApiClient::respondError(400, "Unauthorized");
        }

        if ($currentUser->isEntityCoordinator() || $currentUser->isEntityUser()) {
            //try{
            $requestData = $request->only('ratings', 'exit');

            //get EC entity ID
            if ($currentUser->isEntityCoordinator()) {
                /** @var Entity $entity */
                $entity = $currentUser->entity;
            } else {
                /** @var Entity $entity */
                $entity = $currentUser->EntityUserEntity->first();
            }


            //get active campaign ID that has this entity ID
            /** @var Campaign $campaign */
            $campaign = $entity->activeCampaign->first();

            //get assessment ID for current active campaign
            $assessment = $campaign->assessment;

            $requestData['entity_id'] = $entity->id;
            $requestData['campaign_id'] = $campaign->id;
            $requestData['assessment_id'] = $assessment->id;

            // save assesment ratings
            $this->ratingService->create($requestData);

            $entityProgress = $this->campaignService->getCampaignEntityProgress($campaign, $entity);
            CampaignEntity::whereEntityId($requestData['entity_id'])->whereCampaignId($requestData['campaign_id'])->update(
                [
                    'self_assessment_progress_percentage' => $entityProgress['self_assessment_progress_percentage']
                ]
            );

            $entityProgress = $this->campaignService->getCampaignEntityProgress($campaign, $entity);
            CampaignEntity::whereEntityId($requestData['entity_id'])->whereCampaignId($requestData['campaign_id'])->update(
                [
                    'self_assessment_progress_percentage' => $entityProgress['self_assessment_progress_percentage']
                ]
            );

            $log_parameters = array(
                array(
                    'parameter_name' => LogType::entity_id,
                    'parameter_value' => $entity->id,
                ),
                array(
                    'parameter_name' => LogType::entity_name_ar,
                    'parameter_value' => $entity->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::entity_name_en,
                    'parameter_value' => $entity->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_id,
                    'parameter_value' => $campaign->id,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_ar,
                    'parameter_value' => $campaign->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::campaign_name_en,
                    'parameter_value' => $campaign->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::assessment_id,
                    'parameter_value' => $assessment->id,
                ),
                array(
                    'parameter_name' => LogType::assessment_name_en,
                    'parameter_value' => $assessment->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::assessment_name_ar,
                    'parameter_value' => $assessment->translate('ar')->name,
                ),
                array(
                    'parameter_name' => LogType::role_name_en,
                    'parameter_value' => $currentUser->role->translate('en')->name,
                ),
                array(
                    'parameter_name' => LogType::role_name_ar,
                    'parameter_value' => $currentUser->role->translate('ar')->name,
                )
            );

            if (array_key_exists("exit", $requestData) && $requestData['exit']) {
                //send the notification to EC with report link
                $inductionDetails = $campaign->getInductionDetails($entity->id)->get()->first();
                $assessment_type = $inductionDetails->pivot->assessment_type;
                if ($currentUser->isEntityCoordinator() && $assessment_type == AssessmentType::SELF_ASSESSMENT) {
                    //update campaign_entity finished_at AND finished_score
                    $lastScore = $this->reportService->getLastScore($campaign, $entity, $assessment_type);
                    $this->campaignService->saveInductionDetails($campaign, $entity, ['finished_at' => date("Y-m-d h:i:s", time()), 'finished_score' => $lastScore]);

                    //send self assessment report
                    $fileName = $this->reportService->processSelfAssessmentPDF($campaign, $entity, true);
                    $token = $this->reportService->createFileToken($fileName);
                    $url = route('getFile', [$fileName, $token]);
                    $currentUser->notify(new ECSubmitAssessment($url));
                    $currentUser->notify(new SurveyEmail($campaign->id, $entity->id));

                    /*
                                $log_parameters[] = array(
                                    'parameter_name'=> LogType::campaign_at_last,
                                    'parameter_value' => 1
                                );
                                $log_parameters[] = array(
                                    'parameter_name'=> LogType::campaign_last_score,
                                    'parameter_value' => $lastScore
                                );
                                $log_parameters[] = array(
                                    'parameter_name'=> LogType::user_name,
                                    'parameter_value' => $currentUser->first_name." ".$currentUser->last_name
                                );
                                $log_parameters[] = array(
                                    'parameter_name'=> LogType::type_ar,
                                    'parameter_value' => trans('assessmentType.SELF_ASSESSMENT', [],'ar')
                                );
                                $log_parameters[] = array(
                                    'parameter_name'=> LogType::type_en,
                                    'parameter_value' => trans('assessmentType.SELF_ASSESSMENT', [],'en')
                                );
                    */
                }

                //log: Submit Assessment
                /*
         $action_name = LogType::actions["submit_assessment"];
                 $this->logsService->create_logs($action_name  ,$log_parameters);
         */
                return ApiClient::respondSuccess(__('assessments.rating.exit'));
            }

            $action_name = LogType::actions["save_assessment"];
            $this->logsService->create_logs($action_name, $log_parameters);
            return ApiClient::respondSuccess(__('assessments.rating.success'));
            // }catch(\Exception $e){
            // 	return ApiClient::respondError($e->getCode() ?? 500, __('assessments.rating.failed'),$e->getMessage());
            // }
        }

        return ApiClient::respondError(500, "You role is not Entity Co-ordinator.");
    }

    /**
     * View assessment for entity coordinator and entity user
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function entityCoordinatorView(Request $request): Response|ResponseFactory
    {

        $headerAuthorizedUser = User::where('last_token', ($request->header('Authorization')))->first();


        /** @var User $currentUser */
        $currentUser = auth('api')->user() ?? $headerAuthorizedUser;

        if ($currentUser === null) {
            return ApiClient::respondError(400, "Unauthorized");
        }

        if ($currentUser->isEntityCoordinator() || $currentUser->isEntityUser()) {
            try {
                if ($currentUser->isEntityCoordinator()) {
                    //get EC entity
                    $entity = $currentUser->entity;
                } else if ($currentUser->isEntityUser()) {
                    //get EU entity
                    $entity = $currentUser->EntityUserEntity->first();
                }

                if (empty($entity)) {
                    return ApiClient::respondError(400, trans('entities.view.none'));
                }

                //get active campaign ID that has this entity ID
                /** @var Campaign|null $campaign */
                $campaign = $entity->activeCampaign->first();


                //get assessment ID for current active campaign
                $assessment = $campaign->assessment;

                $output = [];
                $output['entity_id'] = $entity->id;
                $output['campaign_id'] = $campaign->id;

                //get assessment details
                $output['id'] = $assessment->id;
                $output['name'] = $campaign->name . " : " . $assessment->name;
                $output['translations'] = $assessment->translations;

                $submitted = $campaign->getCampaignAllStages($entity->id, $currentUser);
                $output['submitted'] = $submitted;

                $output['readonly'] = $this->campaignService->disabledCampaign($campaign, $entity, $currentUser);

                //get assessment type for this entity in the campaign
                $entityWithInduction = $campaign->getInductionDetails($entity->id)->get()->first();
                $output['assessment_type'] = $entityWithInduction->pivot->assessment_type;

                if ($currentUser->isEntityUser()) {
                    $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id, [], $currentUser->id);
                } else if ($currentUser->isEntityCoordinator()) {
                    $ratings = $this->ratingService->getCampaignEntityRatings($campaign->id, $entity->id);
                }

                $questions_answered = $this->ratingService->isUserAnsweredCampaignEntity($campaign, $entity, $currentUser);
                if (!empty($ratings)) {
                    $ratings = $ratings['byquestion'];
                }

                $output['questions_number'] = $questions_answered;
                $output['answered'] = false;
                $hasEvidences = false;

                //get assessment pillars
                $pillars = $this->campaignService->getPillars($campaign, $entity);
                $output['pillars'] = [];
                foreach ($pillars as $pillar) {
                    $evidences = $this->campaignService->getCampaginEntityEvidencesPerPillars($campaign, $entity, $pillar);
                    if (count($evidences) > 0) {
                        $hasEvidences = $this->evidenceService->userHasEvidences($currentUser, $campaign, $entity);
                    }

                    $onePillar = [
                        'id' => $pillar->id,
                        'name' => $pillar->name,
                        'description' => $pillar->description,
                        'evidences' => $evidences,
                        'translations' => $pillar->translations
                    ];

                    //get pillar sections
                    $sections = $this->pillarService->getPillarSections($pillar);
                    $onePillar['sections'] = [];
                    foreach ($sections as $section) {
                        $oneSection = [
                            'id' => $section->id,
                            'name' => $section->name,
                            'description' => $section->description,
                            'translations' => $section->translations
                        ];

                        //todo: get section improvement plan, analysis comment and reason for skipping advisor rating

                        //get section questions
                        $oneSection['questions'] = [];
                        $questions = $this->sectionService->getSectionQuestions($section);
                        foreach ($questions as $question) {

                            $questionـevidences = $this->campaignService->getCampaginEntityEvidencesPerPillars($campaign, $entity, $question);

                            $questionCriterias = $this->assessmentService->getQuessionCriteriaGrouped($campaign->id, $entity->id, $question);

                            $oneQuestion = [
                                'id' => $question->id,
                                'question' => $question->question_text,
                                'criterias' => $questionCriterias,
                                'evidences' => $questionـevidences,
                                'description' => $question->description,
                                'translations' => $question->translations
                            ];

                            //get question ratings
                            $finalRatings = [
                                'self' => -1,
                                'assessor' => -1,
                                'advisor' => -1,
                                'maturity' => -1
                            ];

                            if (isset($ratings[$question->id])) {
                                foreach ($ratings[$question->id] as $rate_type => $score) {
                                    if ($score > 0) {
                                        switch ($rate_type) {
                                            case 1:
                                                $finalRatings['self'] = $score;
                                                break;
                                            case 2:
                                                $finalRatings['assessor'] = $score;
                                                break;
                                            case 3:
                                                $finalRatings['advisor'] = $score;
                                                break;
                                            case 4:
                                                $finalRatings['maturity'] = $score;
                                                break;
                                        }
                                    }
                                }
                            }
                            $oneQuestion['ratings'] = $finalRatings;

                            $oneSection['questions'][] = $oneQuestion;
                        }

                        $onePillar['sections'][] = $oneSection;
                    }
                    $output['pillars'][] = $onePillar;
                }

                if ($questions_answered > 0 || $hasEvidences || $submitted['self'] || $campaign->status == 0) {
                    $output['answered'] = true;
                }

                return ApiClient::respondSuccess("", $output);
            } catch (Exception $e) {
                return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
            }
        } else {
            return ApiClient::respondError(500, "You role is not Entity Co-ordinator.");
        }
    }

    /**
     * for development process: export assessment details into json object
     * @param int $assessmentID
     * @param ViewRequest $request
     * @return ResponseFactory|Response
     */
    public function exportjson(int $assessmentID, ViewRequest $request): Response|ResponseFactory
    {
        $requestData = $request->only(['campaign_id', 'entity_id']);
        $campaignID = $requestData['campaign_id'];
        $entityID = $requestData['entity_id'];

        $output = [];

        try {
            $campaign = $this->campaignService->find($campaignID);
            $entity = $this->entityService->get($entityID);

            //get assessment details
            $assessment = $this->assessmentService->findOneByID($assessmentID);

            //ApiClient::validateUserCan('viewCampaignEntityAssessment', $assessment, $campaign, $entity);

            foreach ($assessment->translations as $translation) {
                $output['name:' . $translation->locale] = $translation->name;
            }

            //get assessment pillars
            $pillars = $this->assessmentService->getAssessmentPillars($assessment);
            $output['pillars'] = [];
            foreach ($pillars as $pillar) {
                $onePillar = [
                    'evidences' => []
                ];

                foreach ($pillar->translations as $translation) {
                    $onePillar['name:' . $translation->locale] = $translation->name;
                    $onePillar['description:' . $translation->locale] = $translation->description;
                }

                $allevidences = $pillar->evidences;
                foreach ($allevidences as $evidence) {
                    $oneEvidence = [];
                    if ($evidence->translations) {
                        foreach ($evidence->translations as $translation) {
                            $oneEvidence['name:' . $translation->locale] = $translation->name;
                            $oneEvidence['description:' . $translation->locale] = $translation->description;
                        }
                    }
                    $onePillar['evidences'][] = $oneEvidence;
                }

                //get pillar sections
                $sections = $this->pillarService->getPillarSections($pillar);
                $onePillar['sections'] = [];
                foreach ($sections as $section) {
                    $oneSection = [];

                    foreach ($section->translations as $translation) {
                        $oneSection['name:' . $translation->locale] = $translation->name;
                        $oneSection['description:' . $translation->locale] = $translation->description;
                    }

                    //get section questions
                    $oneSection['questions'] = [];
                    $questions = $this->sectionService->getSectionQuestions($section);
                    foreach ($questions as $question) {
                        $oneQuestion = [];

                        foreach ($question->translations as $translation) {
                            $oneQuestion['question:' . $translation->locale] = $translation->question_text;
                            $oneQuestion['description:' . $translation->locale] = $translation->description;
                            $oneQuestion['title:' . $translation->locale] = $translation->title;
                            $oneQuestion['current2:' . $translation->locale] = $translation->current2;
                            $oneQuestion['current3:' . $translation->locale] = $translation->current3;
                            $oneQuestion['current4:' . $translation->locale] = $translation->current4;
                            $oneQuestion['current5:' . $translation->locale] = $translation->current5;
                            $oneQuestion['future3:' . $translation->locale] = $translation->future3;
                            $oneQuestion['future4:' . $translation->locale] = $translation->future4;
                            $oneQuestion['future5:' . $translation->locale] = $translation->future5;
                            $oneQuestion['future6:' . $translation->locale] = $translation->future6;
                        }

                        $oneQuestion['weight'] = $question->weight;

                        $oneSection['questions'][] = $oneQuestion;
                    }

                    $onePillar['sections'][] = $oneSection;
                }
                $output['pillars'][] = $onePillar;
            }

            return ApiClient::respondSuccess("", $output);
            //dd($output);
        } catch (Exception $e) {
            return ApiClient::respondError($e->getCode() ?? 500, $e->getMessage());
        }
    }


    public function getAssessmentServices($assessment, $campaign_id, $entity_id, $stage)
    {
        $services = [];
        foreach ($assessment->services as $service) {
            $checker = AssessmentServiceValue::whereCampaignId($campaign_id)->whereEntityId($entity_id)->whereAssessmentId($assessment->id)->whereServiceId($service->id)->whereRateType($stage);
            if ($checker->exists()) {
                $serv_val = $checker->first();
                $service = $service->toArray();
                $service['value'] = $serv_val->value;
            } else {
                $service = $service->toArray();
            }
            $services[] = $service;
        }
        return $services;
    }
    private function getAdjustedStage($stage, $currentUser, $campaignID, $entityID)
    {
        if ($currentUser->isEntityCoordinator()) {
            $stage = 1;
        }
        if ($stage == 4 && !$this->hasSevedStageRating($stage, $campaignID, $entityID)) {
            $stage = 2;
        }
        if ($stage == 5 && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(4)->exists()) {
            $stage = 4;
        }
        if ($stage == 6 && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(5)->exists()) {
            $stage = 4;
        }
        if ($stage == 7 && !$this->hasSevedStageRating($stage, $campaignID, $entityID) && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(6)->exists()) {
            $stage = 4;
        }
        if ($stage == 8 && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(7)->exists()) {
            $stage = 7;
        }
        if ($stage == 9 && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(8)->exists()) {
            $stage = 7;
        }
        if ($stage == 10 && SubmittedCampaigns::whereCampaignId($campaignID)->whereEntityId($entityID)->whereType(9)->exists()) {
            $stage = 7;
        }
        return $stage;
    }
}
