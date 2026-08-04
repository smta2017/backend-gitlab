<?php

namespace App\Services;

use App\AssessmentComment;
use App\AssessmentServiceValue;
use App\Criteria;
use App\CriteriaAssessment;
use App\CriteriaRate;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\Question;
use App\Entities\Rating;
use App\Entities\RatingComment;
use App\Entities\Section;
use App\Entities\SubmittedCampaigns;
use App\Entities\User;
use App\Enums\AdvisorRating;
use App\Enums\RatingType;
use App\Factories\CommentSectionFactoryInterface;
use App\Factories\RatingFactoryInterface;
use App\Factories\SubmittedCampaignsFactoryInterface;
use App\Notifications\AdvisorSubmitAssessment;
use App\Notifications\EUFinishAllPillars;
use App\Notifications\EUSubmitSelfAssessment;
use App\PillarComment;
use App\RateStrengthPoint;
use App\Repositories\CampaignRepository;
use App\Repositories\CommentSectionRepository;
use App\Repositories\RatingRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RatingService
{

    public $ratings;
    public $ratingFactory;
    public $campaigns;
    public $submittedCampaignsFactory;
    public $comments;
    public $commentFactory;

    public function __construct(
        RatingRepository                   $ratings,
        RatingFactoryInterface             $ratingFactory,
        CampaignRepository                 $campaigns,
        SubmittedCampaignsFactoryInterface $submittedCampaignsFactory,
        CommentSectionRepository           $comments,
        CommentSectionFactoryInterface     $commentFactory,
        private readonly CampaignService   $campaignService,
        private readonly AssessmentService $assessmentService,

    ) {
        $this->ratings = $ratings;
        $this->ratingFactory = $ratingFactory;
        $this->campaigns = $campaigns;
        $this->submittedCampaignsFactory = $submittedCampaignsFactory;
        $this->comments = $comments;
        $this->commentFactory = $commentFactory;
    }

    /**
     * Get list of all ratings
     * @param array $params Extra options or filters params
     * @return Collection   Collection of ratings
     */
    public function all(array $params) {}

    public function checkCampaignEntityStage(int $campaignID, int $entityID)
    {

        /** @var User|null $currentUser */
        $currentUser = auth("api")->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }

        try {
            $campaign = $this->campaigns->find($campaignID);
        } catch (Exception $e) {
            throw new RuntimeException("Campaign not found!");
        }

        //get current campaign assessment score stage
        $stage = $campaign->getCampaignStage($entityID);
        //dd($stage);
        if ($stage == SubmittedCampaigns::FINAL_STAGE) {
            throw new RuntimeException("All stages completed, you can't save a score!");
        }

        //check if this rating is in the default sequence
        if ($stage == 0) {
            if (!($currentUser->isEntityUser() || $currentUser->isEntityCoordinator())) {
                ///throw new \Exception("Campaign is on stage (Self Assessment) and your role isn't Entity Co-ordinator or Entity User");
            }
        } else if ($stage == 1) {
            if (!($currentUser->isAssessor())) {
                ///throw new \Exception("Campaign is on stage (Assessor Assessment) and your role isn't Assessor");
            }
        } else if ($stage == 2) {
            if (!($currentUser->isAdvisor() || $currentUser->isMasterAssessor())) {
                ///throw new \Exception("Campaign is on stage (Advisor Assessment) and your role isn't Advisor or Master Assessor");
            }
        } else if ($stage == 3) {
            if (!($currentUser->isMasterAssessor())) {
                //throw new \Exception(trans('assessments.rating.skipped'));
                //throw new \Exception("Campaign is on stage (Maturity Assessment) and your role isn't Master Assessor");
            }
        } else if ($stage >= SubmittedCampaigns::FINAL_STAGE) {
            if ($currentUser->isEntityCoordinator()) {
                $stage = 0;
            } else if ($currentUser->isEntityUser()) {
            } else if ($currentUser->isAssessor()) {
                $entity = Entity::find($entityID);
                if ($campaign->isSelfAssessmentSubmitted($entity)) {
                    $stage = 1;
                }
            } else {
                throw new RuntimeException("Campaign is on stage (Self Assessment) and your role isn't entity coordinator");
            }
        }

        //if the current user role_id == 6 OR 5 (self score)
        //if the current user role_id == 3 (assessor score)
        //if the current user role_id == 4 (advisor score)
        //if the current user role_id == 2 (maturity score)
        return $stage + 1;
    }


    public function create(array $requestData)
    {
        /** @var User|null $currentUser */
        $currentUser = auth("api")->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }
        $entity = Entity::find($requestData['entity_id']);
        $campaign = Campaign::find($requestData['campaign_id']);

        $campaignID = $requestData['campaign_id'];
        $entityID = $requestData['entity_id'];
        $assessment_id = $requestData['assessment_id'];
        $ratings = $requestData['ratings'];

        $assessment = $this->assessmentService->findOneByID($assessment_id);


        if ($currentUser->isAssessor() || $currentUser->isAdvisor() || $currentUser->isMasterAssessor()) {
            $analysis_comments = $requestData['analysis_comments'] ?? [];
            $improvement_plans = $requestData['improvement_plans'] ?? [];
            $section_analysis_comments = $requestData['section_analysis_comments'] ?? [];
        }

        unset($requestData['ratings']);
        if (isset($requestData['exit'])) {
            $exit = $requestData['exit'];
            unset($requestData['exit']);
        } else {
            $exit = 0;
        }

        if (isset($requestData['exit'])) {
            $rollback = $requestData['rollback'];
        }

        $requestData['added_by'] = $currentUser->id;

        if ($stage = $this->checkCampaignEntityStage($campaignID, $entityID)) {
            $currentCapablities = $requestData['assessment_current_capablities'] ?? '';
            $improvementPlan = $requestData['assessment_improvement_plan'] ?? '';
            $assessmentScore = $requestData['assessment_score'] ?? null;
            $executivePosition = $requestData['assessment_executive_position'] ?? '';
            $nextStep = $requestData['assessment_next_step'] ?? '';
            $executive_manger_comment = $requestData['assessment_executive_manger_comment'] ?? '';
            $executive_manger_approval = $requestData['assessment_executive_manger_approval'] ?? '';
            $quality_comment = $requestData['assessment_quality_comment'] ?? '';

            $services = (isset($requestData['services']) && $requestData['services']) ? $requestData['services'] :  [];



            // if (count($ratings) > 0) {
            foreach ($ratings as $questionID => $question_details) {
                // check if $question_details contains criterias key
                if (is_array($question_details) || !array_key_exists('criterias', $question_details)) {
                    $question_criteria = $question_details['criterias'] ?? [];
                } else {
                    $question_criteria = $question_details;
                }

                $question_origin = Question::find($questionID);

                $rate = 0;
                if (count($question_criteria) == 1 && $question_criteria[0] == "0") {
                    $rate = 1;
                } else {
                    if (!count($question_criteria) == 0) {
                        $rate = $this->getCriteriaRating($question_origin->code, $question_criteria);
                    }
                }

                if ($currentUser->isAdvisor()) {
                    if (!in_array($rate, [AdvisorRating::APPROVED, AdvisorRating::REJECTED])) {
                        // $rate = AdvisorRating::REJECTED;
                    }
                }
                $requestData['question_id'] = $questionID;
                $requestData['score'] = $rate;
                $requestData['rate_type'] = $stage;
                $requestData['added_by'] = $currentUser->id;
                if (($currentUser->isAssessor() || $currentUser->isAdvisor() || $currentUser->isMasterAssessor())) {
                    $requestData['assessor_comment'] = $question_details['assessor_comment'] ?? '';
                    $requestData['assessor_comment2'] = $question_details['assessor_comment2'] ?? '';
                    $requestData['master_assessor_comment'] = $question_details['master_assessor_comment'] ?? '';
                    $requestData['master_assessor_approval'] = $question_details['master_assessor_approval'] ?? NULL;

                    //  // todelete for test only
                    // if ($question_details['assessor_comment']) {
                    //     $requestData['comment'] = $question_details['assessor_comment'];
                    // } elseif ($question_details['master_assessor_comment']) {
                    //     $requestData['comment'] = $question_details['master_assessor_comment'];
                    // } elseif ($question_details['quality_comment']) {
                    //     $requestData['comment'] = $question_details['quality_comment'];
                    // }
                    // // todelete

                    $requestData['quality_comment'] = $question_details['quality_comment'] ?? '';

                    $requestData['comment'] = $question_details['comment'] ?? '';

                    $requestData['quality_approval'] = isset($question_details['quality_approval']) ? $question_details['quality_approval'] : NULL;
                    $requestData['visit_questions'] = $question_details['visit_questions'] ?? '';
                    $requestData['most_views'] = $question_details['most_views'] ?? '';
                }
                // check $question_details['quality_approval'] in 1 or 0 not -1
                if (isset($question_details['quality_approval'])) {
                    $requestData['score'] =  $question_details['quality_approval'];
                }
                // check $question_details['master_assessor_approval'] in 1 or 0 not -1
                if (isset($question_details['master_assessor_approval'])) {
                    $requestData['score'] =  $question_details['master_assessor_approval'];
                }



                //save the rating and for (assessor and master assessor) save assessor_comment
                $saved_rate = $this->ratingFactory->create($requestData);


                // =============== add criteria answers ==========================

                $data = [];
                foreach ($question_criteria as $criteria_code) {
                    $data[] = [
                        'rating_id' => $saved_rate->id,
                        'criteria_code' => $criteria_code,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                CriteriaRate::whereRatingId($saved_rate->id)->delete();
                CriteriaRate::insert($data);
                // $saved_rate->criterias()->sync($question_criteria);

                // =============== add criteria answers ==========================

                // =============== add strength_points and improve_plan ==========================

                $strength_points_data = $question_details['strength_points'] ?? [];
                $improve_plans = $question_details['improve_plan'] ?? [];

                $strength_points = collect($strength_points_data)->map(function ($item) use ($saved_rate) {
                    $code = array_key_first($item);
                    $value = $item[$code];
                    $criteria_id = Criteria::where('CRITERIA_CD', '=', $code)->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')->first()->CRITERIA_ID;
                    return [
                        'criteria_code' => $code,
                        'type' => 'strength',
                        'criteria_id' => $criteria_id,
                        'rating_id' => $saved_rate->id,
                        'category' => 'partial',
                        'answer' => $value ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),

                    ];
                })->toArray();

                $improve_plans = collect($improve_plans)->map(function ($item) use ($saved_rate) {
                    $code = array_key_first($item);
                    $value = $item[$code];
                    $criteria_id = Criteria::where('CRITERIA_CD', '=', $code)->where('CRITERIA_TYPE', 'QUESTION_IMPROVEMENT_PLAN')->first()->CRITERIA_ID;
                    return [
                        'criteria_code' => $code,
                        'type' => 'improvement',
                        'rating_id' => $saved_rate->id,
                        'criteria_id' => $criteria_id,
                        'category' => 'partial',
                        'answer' => $value ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),

                    ];
                })->toArray();

                RateStrengthPoint::whereRatingId($saved_rate->id)->whereType('strength')->whereCategory('partial')->delete();
                RateStrengthPoint::insert($strength_points);

                RateStrengthPoint::whereRatingId($saved_rate->id)->whereType('improvement')->whereCategory('partial')->delete();
                RateStrengthPoint::insert($improve_plans);



                $rate_strength_points_data = $question_details['rate_strength_points'] ?? [];
                $rate_improve_plans = $question_details['rate_improve_plan'] ?? [];

                $rate_strength_points = collect($rate_strength_points_data)->map(function ($item) use ($saved_rate) {
                    $code = array_key_first($item);
                    $value = $item[$code];
                    $criteria_id = Criteria::where('CRITERIA_CD', '=', $code)->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')->first()->CRITERIA_ID;
                    return [
                        'criteria_code' => $code,
                        'type' => 'strength',
                        'rating_id' => $saved_rate->id,
                        'criteria_id' => $criteria_id,
                        'category' => 'normal',
                        'answer' => $value ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();

                $rate_improve_plans = collect($rate_improve_plans)->map(function ($item) use ($saved_rate) {
                    $code = array_key_first($item);
                    $value = $item[$code];
                    $criteria_id = Criteria::where('CRITERIA_CD', '=', $code)->where('CRITERIA_TYPE', 'QUESTION_IMPROVEMENT_PLAN')->first()->CRITERIA_ID;
                    return [
                        'criteria_code' => $code,
                        'type' => 'improvement',
                        'rating_id' => $saved_rate->id,
                        'criteria_id' => $criteria_id,
                        'category' => 'normal',
                        'answer' => $value ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                })->toArray();

                RateStrengthPoint::whereRatingId($saved_rate->id)->whereType('strength')->whereCategory('normal')->delete();
                RateStrengthPoint::insert($rate_strength_points);

                RateStrengthPoint::whereRatingId($saved_rate->id)->whereType('improvement')->whereCategory('normal')->delete();
                RateStrengthPoint::insert($rate_improve_plans);
            }
            // }


            //for assessor and master assessor save analysis_comments, improvement_plans and section_analysis_comments
            if ($currentUser->isAssessor() || $currentUser->isAdvisor() || $currentUser->isMasterAssessor()) {
                $section_comments = []; //array of improvement_plan and analysis_comment with the key of section id
                $pillar_comments = []; //array of pillar comments
                if (is_array($improvement_plans)) {
                    foreach ($improvement_plans as $section_id => $plan) {
                        $section_comments[$section_id]['improvement_plan'] = $plan;
                    }
                }

                if (is_array($section_analysis_comments)) {
                    foreach ($section_analysis_comments as $section_id => $analysis) {
                        $section_comments[$section_id]['analysis_comment'] = $analysis;
                    }
                }

                if (is_array($requestData['pillar_key_strengths'] ?? [])) {
                    foreach ($requestData['pillar_key_strengths'] as $pillar_id => $key_strength) {
                        $pillar_comments[$pillar_id]['key_strengths'] = $key_strength;
                    }
                }
                if (is_array($requestData['pillar_key_improvement'] ?? [])) {
                    foreach ($requestData['pillar_key_improvement'] as $pillar_id => $key_improvement) {
                        $pillar_comments[$pillar_id]['key_improvement'] = $key_improvement;
                    }
                }



                if ($currentUser->isAssessor()) {
                    $rate_type = RatingType::ASSESSOR;
                }

                if ($currentUser->isAdvisor()) {
                    $rate_type = RatingType::ADVISOR;
                }

                if ($currentUser->isMasterAssessor()) {
                    $rate_type = RatingType::MATURITY;
                }

                foreach ($section_comments as $section_id => $oneComment) {
                    $commentDetails = [
                        'section_id' => $section_id,
                        'user_id' => $currentUser->id,
                        'improvement_plan' => ($oneComment['improvement_plan'] ?? ''),
                        'analysis_comment' => ($oneComment['analysis_comment'] ?? ''),
                        'skip_advisor_reason' => '',
                        'entity_id' => $entityID,
                        'campaign_id' => $campaignID,
                        'rate_type' => $stage
                    ];
                    $this->commentFactory->create($commentDetails);
                }

                foreach ($pillar_comments as $pillar_id => $oneComment) {
                    $commentDetails = [
                        'assessment_id' => $assessment_id,
                        'pillar_id' => $pillar_id,
                        'user_id' => $currentUser->id,
                        'rate_type' => $stage,
                        "key_improvement" => ($oneComment['key_improvement'] ?? ''),
                        'key_strengths' => ($oneComment['key_strengths'] ?? ''),
                        'entity_id' => $entityID,
                        'campaign_id' => $campaignID,
                    ];

                    PillarComment::updateOrCreate(
                        [
                            'assessment_id' => $assessment_id,
                            'pillar_id' => $pillar_id,
                            'entity_id' => $entityID,
                            'rate_type' => $stage,
                            'campaign_id' => $campaignID
                        ],
                        $commentDetails
                    );
                }
            }


            //save assessment comment
            if (!empty($currentCapablities) || !empty($improvementPlan) || !empty($assessmentScore) || !empty($executivePosition) || !empty($nextStep) || !empty($executive_manger_comment) || !empty($executive_manger_approval) || !empty($quality_comment)) {
                $assessment_comment = [
                    'assessment_id' => $assessment_id,
                    'user_id' => $currentUser->id,
                    'campaign_id' => $campaignID,
                    'entity_id' => $entityID,
                    'rate_type' => $stage,
                    'current_capablities' => $requestData['assessment_current_capablities'] ?? '',
                    'improvement_plan' => $requestData['assessment_improvement_plan'] ?? '',
                    'score' => $requestData['assessment_score'] ?? null,
                    'executive_position' => $requestData['assessment_executive_position'] ?? '',
                    'next_step' => $requestData['assessment_next_step'] ?? '',
                    'executive_manger_comment' => $requestData['assessment_executive_manger_comment'] ?? '',
                    'executive_manger_approval' => $requestData['assessment_executive_manger_approval'] ?? '',
                    'quality_comment' => $requestData['assessment_quality_comment'] ?? '',

                ];

                AssessmentComment::updateOrCreate(
                    [
                        'assessment_id' => $assessment_id,
                        'entity_id' => $entityID,
                        'campaign_id' => $campaignID,
                        'rate_type' => $stage,

                    ],
                    $assessment_comment
                );
            }


            if ($services != []) {
                foreach ($services as $service) {
                    $service_value = [
                        'assessment_id' => $assessment_id,
                        'user_id' => $currentUser->id,
                        'campaign_id' => $campaignID,
                        'entity_id' => $entityID,
                        'service_id' => $service['id'],
                        'rate_type' => $stage,
                        'value' => $service['value'],
                    ];

                    AssessmentServiceValue::updateOrCreate(
                        [
                            'assessment_id' => $assessment_id,
                            'entity_id' => $entityID,
                            'campaign_id' => $campaignID,
                            'service_id' => $service['id'],
                        ],
                        $service_value
                    );
                }
            }

            // $entityProgress = $this->campaignService->getCampaignEntityProgress($requestData['campaign']);

            // $entityProgress = $requestData['entity_progress'];
            // CampaignEntity::whereEntityId($requestData['entity_id'])->whereCampaignId($requestData['campaign_id'])->update(['self_assessment_progress_percentage' => $entityProgress['self_assessment_progress_percentage']]);



            $log_description = "rating_saved";

            // add database transaction
            \DB::beginTransaction();
            if ($exit == 1) {
                $log_description = "rating_sent";

                //add a row to the table "submittedcampaigns"
                $args = [
                    'campaign_id' => $campaignID,
                    'user_id' => $currentUser->id,
                    'entity_id' => $entityID,
                    'type' => $stage
                ];
                $this->submittedCampaignsFactory->create($args);


                if ($currentUser->isEntityUser()) {
                    $entityCoordinator = $entity->entityCoordinator;
                    $entityCoordinator->notify(new EUSubmitSelfAssessment($currentUser, $campaign));
                    //check if all entity users finished their self assessment
                    if ($campaign->getEntityUsersSubmittionCount($entityID) == count($campaign->entityUsers($entityID)->get())) {
                        $entityCoordinator->notify(new EUFinishAllPillars());
                    }
                }

                $saved_rate = $this->updateRatingComment($requestData);


                if ($currentUser->isAssessor()) {
                    //send notification email to master assessor that this assessor finalized his assessment
                }

                if ($currentUser->isAdvisor()) {
                    //send notification email to master assessor that this advisor finalized his assessment
                    $campaign->creator->notify(new AdvisorSubmitAssessment($campaign, $entity));
                }

                if ($stage == SubmittedCampaigns::FINAL_STAGE) {
                    $campaign->status = 0;
                    $campaign->save();
                }
            } else if ($exit == 2) {
                $log_description = "rating_reverted";
                $args = [
                    'campaign_id' => $campaignID,
                    // 'user_id' => $currentUser->id,
                    'entity_id' => $entityID,
                    'type' => $stage - 1
                ];
                SubmittedCampaigns::where($args)->delete();
                $saved_rate = $this->updateRatingComment($requestData);

                // $this->undoRatingComment($requestData);


            }
        } else {
            \DB::rollBack();
            throw new RuntimeException("Validation Failed!");
        }

        $log_attributes = [
            'assessment_id' => $assessment_id,
            'assessment_name' => $assessment->name,
            'stage' => $stage,
            'campaign_id' => $campaignID,
            'campaign_name' => $campaign->name,
            'entity_id' => $entityID,
            'entity_name' => $entity->name,
            'user_id' => auth()->user()->id,
            'user' => auth()->user()->first_name . " " . auth()->user()->last_name,
        ];

        activity()
            ->causedBy(auth()->user())
            ->performedOn($campaign)
            ->withProperties([
                'attributes' => $log_attributes,
            ])
            ->log($log_description);

        \DB::commit();
    }

    public function getCriteriaRatingNew($question, array $user_creiterias, $assessment_id)
    {
        if (empty($user_creiterias)) {
            return null;
        }
        $current_level = 1;
        $question_origin_creiterias = $this->assessmentService->getQuestionCriteriasForLevelNew($question, $assessment_id)->toArray();
        $levels = collect($question_origin_creiterias)->groupBy('level_id')->sortKeysDesc();

        $creiterias = [];
        foreach ($user_creiterias as $creiteria) {
            $cr = CriteriaAssessment::where('criteria_cd', $creiteria)->where('criteria_type', 'QUESTION_CURRENT_CAPABLITIES')->where('status', 'Completed')->where('assessment_id', $assessment_id)->first();
            if (is_null($cr->criteria_instead)) {
                $creiterias[] = $cr->criteria_cd;
            } else {
                $new_cr = CriteriaAssessment::where('criteria_instead', $cr->criteria_instead)->where('criteria_type', 'QUESTION_CURRENT_CAPABLITIES')->where('status', 'Completed')->where('criteria_no', '<=', $cr->criteria_no)->where('assessment_id', $assessment_id)->pluck('criteria_cd')->toArray();
                $creiterias = array_merge($creiterias, $new_cr);
            }
        }

        $creiterias = array_unique($creiterias);
        foreach ($levels as $levelName => $level) {
            $criterias_code = collect($level)->whereNull('or_criteria_cd')->pluck('criteria_cd')->all();
            $criterias_ors = collect($level)->whereNotNull('or_criteria_cd')->all();

            $confirmed = empty(array_diff($criterias_code, $creiterias));
            $confirmed2 = true;

            foreach ($criterias_ors as $criterias_or) {
                if (!empty(array_diff([$criterias_or->criteria_cd], $creiterias)) && !empty(array_diff([$criterias_or->or_criteria_cd], $creiterias))) {
                    $confirmed2 = false;
                    break;
                }
            }

            if ($confirmed && $confirmed2) {
                $current_level = $levelName;
                break;
            }
        }

        return $current_level;
    }

    public function getCriteriaRating($question, array $user_creiterias)
    {
        if (empty($user_creiterias)) {
            return null;
        }
        $current_level = 1;
        $question_origin_creiterias = $this->assessmentService->getQuestionCriteriasForLevel($question)->toArray();
        $levels = collect($question_origin_creiterias)->groupBy('LEVEL_ID')->sortKeysDesc();

        $creiterias = [];
        foreach ($user_creiterias as $creiteria) {
            $cr = Criteria::where('CRITERIA_CD', $creiteria)->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')->where('STATUS', 'Completed')->first();
            if (is_null($cr->CRITERIA_INSTEAD)) {
                $creiterias[] = $cr->CRITERIA_CD;
            } else {
                $new_cr = Criteria::where('CRITERIA_INSTEAD', $cr->CRITERIA_INSTEAD)->where('CRITERIA_TYPE', 'QUESTION_CURRENT_CAPABLITIES')->where('STATUS', 'Completed')->where('CRITERIA_NO', '<=', $cr->CRITERIA_NO)->pluck('CRITERIA_CD')->toArray();
                $creiterias = array_merge($creiterias, $new_cr);
            }
        }

        $creiterias = array_unique($creiterias);
        foreach ($levels as $levelName => $level) {
            $criterias_code = collect($level)->whereNull('OR_CRITERIA_CD')->pluck('CRITERIA_CD')->all();
            $criterias_ors = collect($level)->whereNotNull('OR_CRITERIA_CD')->all();

            $confirmed = empty(array_diff($criterias_code, $creiterias));
            $confirmed2 = true;

            foreach ($criterias_ors as $criterias_or) {
                if (!empty(array_diff([$criterias_or->CRITERIA_CD], $creiterias)) && !empty(array_diff([$criterias_or->OR_CRITERIA_CD], $creiterias))) {
                    $confirmed2 = false;
                    break;
                }
            }

            if ($confirmed && $confirmed2) {
                $current_level = $levelName;
                break;
            }
        }

        return $current_level;
    }

    public function edit(array $attributes, int $ratingId) {}

    public function paginate(array $params)
    {
        return $this->ratings->select(['*'])->where($params['where'])->paginate($params['limit'], $params['columns']);
    }

    public function findOneByID($id)
    {
        if (!empty($id)) {
            try {
                return $this->ratings->find($id);
            } catch (Exception $e) {
                throw new RuntimeException("Rating is not found!");
            }
        }
        throw new RuntimeException("Rating is not found!");
    }

    public function getCampaignEntityRatings(int $campaignID, int $entityID, array $type = [], int $user_id = 0)
    {
        $ratings = $this->ratings->getCampaignEntityRatings($campaignID, $entityID, $type, $user_id);
        if ($ratings->count() > 0) {
            $allRatings = $ratings->get();
            //$return[question_id][type] = score
            $return = ['byquestion' => [], 'bytype' => []];

            foreach ($allRatings as $rate) {
                if ($rate->score > 0) {
                    $return['byquestion'][$rate->question_id][$rate->rate_type] = $rate->score;
                    $return['bytype'][$rate->rate_type][$rate->question_id] = $rate->score;
                }
            }
            return $return;
        }

        return false;
    }

    public function getCampaignEntityRatingsNew(int $campaignID, int $entityID, array $type = [], int $user_id = 0)
    {
        $ratings = $this->ratings->getCampaignEntityRatings($campaignID, $entityID, $type, $user_id);
        if ($ratings->count() > 0) {
            $allRatings = $ratings->get();
            //$return[question_id][type] = score
            $return = ['byquestion' => [], 'bytype' => []];

            foreach ($allRatings as $rate) {
                if ($rate->score != -1) {
                    $return['byquestion'][$rate->question_id][$rate->rate_type] = $rate->score;
                    $return['bytype'][$rate->rate_type][$rate->question_id] = $rate->score;
                }
            }
            return $return;
        }

        return false;
    }

    public function getSectionRatings($campaign_id, $entity_id, $section_id)
    {
        $result = DB::table('ratings')
            ->selectRaw('case when( ratings.rate_type = 1 ) then( SUM( ratings.score * questions.weight ) / SUM( questions.weight ) )else 0 end AS self_score')
            ->selectRaw('case when( ratings.rate_type = 2 ) then( SUM( ratings.score * questions.weight ) / SUM( questions.weight ) )else 0 end AS assessor_score')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('section_id', '=', $section_id)
            ->groupBy(['rate_type', 'section_id'])
            ->limit(4)
            ->get();

        if ($result->count() > 0) {
            $finalResult = [
                'self_score' => $result->first()->self_score,
                'assessor_score' => $result->first()->assessor_score
            ];
            if ($result->count() > 1) {
                $finalResult['assessor_score'] = $result[1]->assessor_score;
            }
            return (object)$finalResult;
        }

        return (object)[
            'self_score' => 0,
            'assessor_score' => 0
        ];
    }
    public function getSectionRatingsNew($campaign_id, $entity_id, $section_id, $rate_type)
    {
        $result = DB::table('ratings')
            ->select('score', 'rate_type')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('section_id', '=', $section_id)
            ->where('rate_type', '=', $rate_type)
            ->get();
        if ($result->count() > 0) {
            $question_count = $result->count();
            $sum_score = $result->sum('score');

            return $sum_score / $question_count;
        }
        return 0;
    }
    public function getSectionWeights($section_id)
    {
        $result = DB::table('questions')
            ->selectRaw('SUM( questions.weight ) AS weights')
            ->where('section_id', '=', $section_id)
            ->limit(1)
            ->get();

        if ($result->count() > 0) {
            return $result->first()->weights;
        }

        return 1;
    }

    public function getPillarRatings($campaign_id, $entity_id, $pillar_id)
    {
        $result = DB::table('ratings')
            ->selectRaw('case when( ratings.rate_type = 1 ) then( (SUM( ratings.score * questions.weight ) / SUM( questions.weight )) / count(section_id) )else 0 end AS self_score')
            ->selectRaw('case when( ratings.rate_type = 2 ) then( (SUM( ratings.score * questions.weight ) / SUM( questions.weight )) / count(section_id) )else 0 end AS assessor_score')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('pillar_id', '=', $pillar_id)
            ->limit(1)
            ->get();

        if ($result->count() > 0) {
            return $result->first();
        }

        return (object)[
            'self_score' => 0,
            'assessor_score' => 0
        ];
    }
    public function getPillarRatingsNew($campaign_id, $entity_id, $pillar_id, $rate_type)
    {
        $result = DB::table('ratings')
            ->select('score', 'rate_type')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('pillar_id', '=', $pillar_id)
            ->where('rate_type', '=', $rate_type)
            ->get();
        if ($result->count() > 0) {
            $question_count = $result->count();
            $sum_score = $result->sum('score');

            return $sum_score / $question_count;
        }
        return 0;
    }


    public function getAssessmentRatings($campaign_id, $entity_id)
    {
        $result = DB::table('ratings')
            ->selectRaw('case when( ratings.rate_type = 1 ) then( ((SUM( ratings.score * questions.weight ) / SUM( questions.weight )) / count(section_id)) / count(pillar_id) )else 0 end AS self_score')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->join('sections', 'questions.section_id', '=', 'sections.id')
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->groupBy(['rate_type', 'pillar_id'])
            ->limit(1)
            ->get();

        if ($result->count() > 0) {
            return $result->first()->self_score;
        }

        return 0;
    }

    public function getQuestionRatings($campaign_id, $entity_id, $question_id)
    {
        $result = $this->getFullQuestionRatings($campaign_id, $entity_id, $question_id);
        if ($result->count() > 0) {
            return $result->first()->self_score;
        }

        return 0;
    }

    public function getFullQuestionRatings($campaign_id, $entity_id, $question_id)
    {
        $result = DB::table('ratings')
            ->selectRaw('case when( ratings.rate_type = 1 ) then( questions.weight * ratings.score )else 0 end AS self_score')
            ->selectRaw('case when( ratings.rate_type = 2 ) then( questions.weight * ratings.score )else 0 end AS assessor_score')
            ->selectRaw('case when( ratings.rate_type = 3 ) then( ratings.score )else 0 end AS advisor_score')
            ->selectRaw('case when( ratings.rate_type = 4 ) then( questions.weight * ratings.score )else 0 end AS maturity_score')
            ->join('questions', 'ratings.question_id', '=', 'questions.id')
            ->where('question_id', '=', $question_id)
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->groupBy(['rate_type', 'weight', 'score'])
            ->get();
        return $result;
    }

    public function isUserAnsweredCampaignEntity(Campaign $campaign, Entity $entity, User $user = null)
    {
        $count = $this->ratings
            ->where("campaign_id", "=", $campaign->id)
            ->where("entity_id", "=", $entity->id);
        if (!empty($user)) {
            $count = $count->where("added_by", "=", $user->id);
        }
        return $count->count();
    }

    public function updateRatingComment($attributes)
    {

        // update RatingComment set submitted_at = 1 whereHas rating_id = ? and user_id = ? and submitted_at = 0
        RatingComment::whereHas('rating', function ($query) use ($attributes) {
            $query->where('campaign_id', $attributes['campaign_id'])
                ->where('entity_id', $attributes['entity_id'])
                ->where('rate_type', $attributes['rate_type']);
        })
            ->where('submitted_at', 0)
            ->update([
                'submitted_at' => 1
            ]);


        return true;
    }
}
