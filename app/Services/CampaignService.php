<?php

namespace App\Services;

use App\Entities\User;
use App\Enums\AssessmentType;
use App\Enums\RatingType;
use App\Enums\ReportType;
use App\Factories\CampaignFactoryInterface;
use App\Factories\SubmittedCampaignsFactoryInterface;
use App\Notifications\CreateCampaign;
use App\Repositories\CampaignRepository;
use App\Helpers\DataHelper;
use App\Entities\Campaign;
use App\Entities\CampaignTranslation;
use App\Entities\Pillar;
use App\Entities\Entity;
use App\Entities\SubmittedCampaigns;
use App\Repositories\CampaignTranslationRepository;
use App\Repositories\EntityRepository;
use App\Repositories\RatingRepository;
use App\Repositories\SurveyEntityDetailsRepository;
use Carbon\Carbon;
use App\Enums\DurationUnit as DurationUnitEnum;
use App\Enums\Role;
use App\Http\Resources\SubmitedStagesResource;
use App\SelfAssessmentDurationStage;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CampaignService
{

    public function __construct(
        public readonly CampaignFactoryInterface           $campaignFactory,
        public readonly CampaignRepository                 $campaigns,
        public readonly EntityRepository                   $entities,
        public readonly CampaignTranslationRepository      $campaignTranslations,
        public readonly RatingRepository                   $ratings,
        public readonly SubmittedCampaignsFactoryInterface $submittedCampaignsFactory,
        public readonly SurveyEntityDetailsRepository    $surveyEntityDetails

    ) {}

    public function all(array $params, User $currentUser = Null)
    {
        $this->updateExpiredCampaignStatus();

        $perPage = $params['per_page'] ?? 10;
        $paginate = $params['paginate'] ?? true;
        $filters = $params['filters'] ?? [];
        $search = $params['search'] ?? '';
        $start_date = $params['start_date'] ?? '';
        $end_date = $params['end_date'] ?? '';
        $self_assessment_duration = $params['self_assessment_duration'] ?? '';
        $status = $params['status'] ?? '';
        $assessment_id = $params['assessment_id'] ?? '';
        $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';

        $query = $this->campaigns->with(['creator', 'assessment']);
        if (!$currentUser) {
            $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        }
        if ($currentUser->isEntityCoordinator() || $currentUser->isEntityUser()) {
            if ($currentUser->isEntityCoordinator()) {
                $entity = $currentUser->entity;
            } else {
                $entity = $currentUser->EntityUserEntity->first();
            }
            $query = $query->whereHas('entities', function ($query) use ($entity) {
                $query->where('entity_id', $entity->id);
            });
        } else if ($currentUser->isAssessor()) {
            $query = $query->whereHas('users', function ($query) use ($currentUser) {
                $query->where('user_id', $currentUser->id)->groupBy('user_id');
            });
        } else if ($currentUser->isAdvisor()) {
            $query = $query->whereHas('entities', function ($query) use ($currentUser) {
                $query->where('advisor_id', $currentUser->id);
                $query->whereIn('assessment_type', [AssessmentType::DEEP_DIVE, AssessmentType::LIGHT]);
            });
            $filters[] = [
                'field' => 'end_date',
                'value' => $currentUser->created_at->format("Y-m-d"),
                'operator' => '>='
            ];
        } else if ($currentUser->isExecutiveManager()) {
            $query = $query->whereHas('entities', function ($query) {
                $query->whereIn('assessment_type', [AssessmentType::DEEP_DIVE, AssessmentType::LIGHT]);
            });
            $filters[] = [
                'field' => 'end_date',
                'value' => $currentUser->created_at->format("Y-m-d"),
                'operator' => '>='
            ];
        }


        if (!empty($filters)) {
            $query = $query->filter($filters);
        }

        $query = $query->getNotDraft();



        if (!empty($self_assessment_duration)) {
            $query = $query->where('self_assessment_duration', $self_assessment_duration);
        }

        if (!empty($status)) {
            $query = $query->where('status', $status);
        }

        if (!empty($assessment_id)) {
            $query = $query->where('assessment_id', $assessment_id);
        }

        if (!empty($start_date)) {
            // $date = Carbon::parse($start_date)->startOfDay();
            $query = $query->whereDate('start_date', '>=', $start_date);
        }

        if (!empty($end_date)) {
            $query = $query->whereDate('end_date', '<=', $end_date);
        }

        if (!empty($search)) {
            $query = $query->whereHas('assessment', function ($q) use ($search) {
                $q->whereHas('translations', function ($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%")
                        ->where('locale', App::getLocale());
                });
            })
                ->orWhereHas('translations', function ($subQuery) use ($search) {
                    $subQuery->where('name', 'LIKE', "%{$search}%")
                        ->where('locale', App::getLocale());
                });
        }

        if (!empty($sortBy) && !empty($sort)) {
            $query = $query->OrderByTranslation($query, "", $sortBy, $sort);
        }

        if ((is_string($paginate) && $paginate === "true") || (is_bool($paginate) && $paginate === true)) {
            $collection = $query->paginate($perPage);
        } else {
            $collection = $query->get();
        }

        // dd($query->toRawSql());
        if ($currentUser->isEntityCoordinator() && $collection->isNotEmpty()) {
            $collection->map(function ($item) use ($currentUser) {
                $item->entity = $currentUser->entity;
                $item->self_end_date = $item->getSelfEndDateAttribute();
                $item->submission_date = $this->getFinalSubmissionDate($item, $item->entity);
                return $item;
            });
        }



        return $collection;
    }

    /**
     * Get campaign info.
     *
     * @param int $id campaign id
     * @param $currentUser
     * @return Campaign
     */
    public function getCampaignWithEntitiesProgress(int $id, $currentUser): Campaign
    {
        try {
            $campaign = $this->campaigns->find($id); //->with(['entities'])
        } catch (Exception $e) {
            Log::error($e);
            throw new RuntimeException('Campaign not found', 404);
        }

        $campaignEntities = $campaign->entities($currentUser)->get();
        $campaignEntitiesWithTrashed = $campaign->entitiesWithTrashed($currentUser)->get();

        $submitted = [
            'self' => 0,
            'assessor' => 0,
            'advisor' => 0,
            'maturity' => 0
        ];

        if ($campaignEntitiesWithTrashed) {
            foreach ($campaignEntitiesWithTrashed as $entity) {
                /*if($campaign->status && $currentUser->isAssessor() && !$campaign->isSelfAssessmentSubmitted($entity)){
                    continue;
                }*/

                if ($currentUser->isAssessor()) {
                    $user = $currentUser;
                } else {
                    $user = $entity->entityCoordinator;
                }
                $stages = $campaign->getCampaignAllStages($entity->id, $user);
                if ($submitted['self'] != 1) {
                    $answered = $this->answeredQuestions($campaign, $entity, [1]);
                    if ($stages['self'] || $answered) {
                        $submitted['self'] = 1;
                    }
                }
                if ($submitted['assessor'] != 1) {
                    $submitted['assessor'] = $stages['assessor'];
                }
                if ($submitted['advisor'] != 1) {
                    $submitted['advisor'] = $stages['advisor'];
                }
                if ($submitted['maturity'] != 1) {
                    $submitted['maturity'] = $stages['maturity'];
                }
                $submitted['current_stage'] = $stages['current_stage'];
            }
        }

        if ($campaignEntities) {
            $campaignEntitiesWithProgress = [];
            foreach ($campaignEntities as $entity) {
                /*if($campaign->status && $currentUser->isAssessor() && !$campaign->isSelfAssessmentSubmitted($entity)){
                    continue;
                }*/
                $campaignEntitiesWithProgress[] = $this->getCampaignEntityProgress($campaign, $entity);
            }
            $campaign->entities = $campaignEntitiesWithProgress;
            $campaign->entities_progress = $campaignEntitiesWithProgress;
        }

        $campaign->submitted = $submitted;
        return $campaign;
    }

    public function getCampaignEntityProgress(Campaign $campaign, Entity $entity = null, $user = null): array
    {
        // $currentUser = auth('api')->user();
        // $currentUser = User::find(553);
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        if ($currentUser->isEntityCoordinator()) {
            $allEntities = $campaign->entities;
            foreach ($allEntities as $oneEntity) {
                if ($oneEntity->id == $currentUser->entity->id) {
                    $entity = $oneEntity;
                }
            }
        }

        if ($currentUser->isEntityUser() || $currentUser->isAssessor()) {
            $user = $currentUser;
        } else {
            $user = $entity->entityCoordinator;
        }

        if (empty($entity)) {
            throw new RuntimeException("Please choose an entity!", 400);
        }

        $submitted = $campaign->getCampaignAllStages($entity->id, $user);



        if (empty($entity->pivot)) {
            $entity = $campaign->getInductionDetails($entity->id)->get()->first();
        }

        $entityWithInduction = $campaign->getInductionDetails($entity->id)->get()->first();

        $inductionMeetingConducted = DataHelper::isSetValue($entityWithInduction->pivot->induction_meeting_date);


        $intiateMeetingConducted = false;
        if ($submitted['assessor']) {
            $intiateMeetingConducted = true;
        }

        if ($currentUser->isAssessor()) {
            $campaign->assessment->campaign_id = $campaign->id;
            $campaign->assessment->entity_id = $entity->id;
            $campaign->assessment->user_id = $user->id;
        }

        $assessment = $campaign->assessment->append('questions_count');
        $assessmentQuestionsCount = $assessment->questions_count;

        //$campaignScores = CampaignEntitySummaryScore::where(['campaign_id' => $campaign->id, 'entity_id' => $entity->id])->first();

        if ($currentUser->isEntityUser()) {
            $selfScores = $this->answeredQuestions($campaign, $entity, [5], $user);
        } else {
            $selfScores = $this->answeredQuestions($campaign, $entity, [1, 5]);
        }

        if ($currentUser->isAssessor()) {
            $assessorScores = $this->answeredQuestions($campaign, $entity, [2], $currentUser);
        } else {
            $assessorScores = $this->answeredQuestions($campaign, $entity, [2]);
        }
        $advisorScores = $this->answeredQuestions($campaign, $entity, [RatingType::ADVISOR]);

        if (!$campaign->isOldCampaign()) {
            $masterAssessorScores = $this->answeredQuestions($campaign, $entity, [RatingType::MATURITY]);
        } else {
            $masterAssessorScores = $this->answeredQuestions($campaign, $entity, [RatingType::MATURITY_OLD]);
        }

        $selfAssessmentProgress = 0;
        $selfAssessmentProgress2 = 0;

        $assessorProgress = 0;
        $assessorProgress2 = 0;

        $stage6Progress = ($campaign->getCampaignAllStages($entity->id)['current_stage'] == 6) ? 100 : 0;
        $stage7Progress = ($campaign->getCampaignAllStages($entity->id)['current_stage'] == 7) ? 100 : 0;

        $advisorProgress = 0;
        $masterAssessorProgress = 0;
        if ($selfScores || $assessorScores) {

            $selfAssessmentProgress = DataHelper::calculatePercentage($selfScores, $assessmentQuestionsCount['fullCount']);

            // $selfAssessmentProgress2 = DataHelper::calculatePercentage($selfScores, $assessmentQuestionsCount['fullCount']);
            $assessorProgress = DataHelper::calculatePercentage($assessorScores, $assessmentQuestionsCount['myCount']);
            $assessorProgress2 = DataHelper::calculatePercentage($assessorScores, $assessmentQuestionsCount['myCount']);
            if ($entityWithInduction->pivot->skip_status) {
                $advisorProgress = 100;
            } else {
                $advisorProgress = DataHelper::calculatePercentage($advisorScores, $assessmentQuestionsCount['fullCount']);
            }
            $masterAssessorProgress = DataHelper::calculatePercentage($masterAssessorScores, $assessmentQuestionsCount['fullCount']);
        }

        $tt = $campaign->getCampaignAllStages($entity->id);

        if ($campaign->getCampaignAllStages($entity->id)['current_stage'] == 2) {
            $sub = SubmittedCampaigns::whereCampaignId($campaign->id)->whereEntityId($entity->id)->where('type', 1)->exists();
            if ($sub) {
                $selfAssessmentProgress = 100;
            }
        } elseif ($campaign->getCampaignAllStages($entity->id)['current_stage'] == 4) {

            $sub = SubmittedCampaigns::whereCampaignId($campaign->id)->whereEntityId($entity->id)->where('type', 3)->exists();
            if ($sub) {
                $selfAssessmentProgress = 100;
            }
        } elseif ($campaign->getCampaignAllStages($entity->id)['current_stage'] == 7) {

            $sub = SubmittedCampaigns::whereCampaignId($campaign->id)->whereEntityId($entity->id)->where('type', 6)->exists();
            if ($sub) {
                $selfAssessmentProgress = 100;
            }
        }




        $isDelayed = $this->isDelayedEntityInCampaign($campaign, $entity, $selfAssessmentProgress);

        $completed = false;


        if ($entity->pivot->assessment_type == AssessmentType::SELF_ASSESSMENT) {
            $intiateMeetingConducted = true;
            $timelineProgressScore = $this->calculateTimelineProgressPercenteage($inductionMeetingConducted, $selfAssessmentProgress, null, null, null, null);
            if ($submitted['self']) {
                $completed = true;
            }
        } else {
            $timelineProgressScore = $this->calculateTimelineProgressPercenteage($inductionMeetingConducted, $selfAssessmentProgress, $assessorProgress, $intiateMeetingConducted, $advisorProgress, $masterAssessorProgress);
            if ($submitted['maturity']) {
                $completed = true;
            }
        }





        $submitted_types = $campaign->SubmittedCampaigns()->where('entity_id', $entity->id)->whereHas('creator', function ($query) {
            $query->where('role_id', '!=', Role::ENTITY_USER);
        })->pluck('type')->toArray();

        if (!$campaign->isOldCampaign()) {
            $timelineProgressScore = (count($submitted['submitted_stages']) / 10) * 100;
        } else {
            $submitted_types = $campaign->SubmittedCampaigns()->where('entity_id', $entity->id)->pluck('type')->toArray();
        }

        $submitted_stages = $this->getSubmittedStages($campaign, $entity, $submitted_types, $assessmentQuestionsCount);

        //$completed = $completed && isset($entity->pivot->induction_meeting_date);

        $induction_meeting_file_url = "";
        if (!empty($entityWithInduction->pivot->induction_meeting_file)) {
            $induction_meeting_file_path = $campaign->id . "_" . $entityWithInduction->pivot->induction_meeting_file;
            $induction_meeting_file_token = $this->createFileToken($induction_meeting_file_path);
            $induction_meeting_file_url = route('getInductionFile', [$induction_meeting_file_path, $induction_meeting_file_token]);
            $induction_meeting_file_url = str_replace(url('/'), env("APP_URL"), $induction_meeting_file_url);
        }

        $surveyEntityDetails = $this->surveyEntityDetails->getCampaignEntitySurveyDetails($campaign->id, $entity->id);
        $isSurveyCompleted = false;
        if ($surveyEntityDetails->count() > 0) {
            $isSurveyCompleted = true;
        }

        $campaign->entity = $entity;

        return [
            'entity_id' => $entity->id,
            'entity_name' => $entity->name,
            'is_delayed' => $isDelayed,
            'isSurveyCompleted' => $isSurveyCompleted,
            'timeline_progress_percentage' => $timelineProgressScore,
            'induction_meeting' => $inductionMeetingConducted,
            'self_assessment_progress_percentage' => $selfAssessmentProgress,
            'self_assessment_progress_percentage2' => $selfAssessmentProgress2,
            'self_assessment_end_date' => $campaign->getSelfEndDateAttribute(),
            'assessor_assessment_progress_percentage' => $assessorProgress,
            'assessor_assessment_progress_percentage2' => $assessorProgress2,
            'stage6_progress_percentage2' => $stage6Progress,
            'stage7_progress_percentage2' => $stage7Progress,
            'intiate_meeting' => $intiateMeetingConducted,
            'advisor_progress_percentage' => $advisorProgress,
            'master_assessor_progress_percentage' => $masterAssessorProgress,
            'skip_advisor_status' => (!empty($entityWithInduction)) ? $entityWithInduction->pivot->skip_status : 0,
            'skip_advisor_reason' => (!empty($entityWithInduction)) ? $entityWithInduction->pivot->skip_reason : "",
            'assessment_type' => $entity->pivot->assessment_type,
            'submitted' => $submitted,
            'submitted_stages' => $submitted_stages,
            'translations' => $entity->translations,
            'completed' => $completed,
            'induction_details' => [
                'induction_meeting_date' => $entityWithInduction->pivot->induction_meeting_date,
                'induction_meeting_attendees' => $entityWithInduction->pivot->induction_meeting_attendees,
                'induction_meeting_notes' => $entityWithInduction->pivot->induction_meeting_notes,
                'induction_meeting_file' => $induction_meeting_file_url
            ]
        ];
    }

    public function getStagePersantage(Campaign $campaign, Entity $entity,  $stage)
    {
        $assessment = $campaign->assessment->append('questions_count');
        $assessmentQuestionsCount = $assessment->questions_count;

        $score = $this->answeredQuestionsNew($campaign, $entity, $stage);
        $pers = DataHelper::calculatePercentage($score, $assessmentQuestionsCount['fullCount']);
        return $pers;
    }

    public function getSubmittedStages(Campaign $campaign, Entity $entity, array $submitted_types, array $assessmentQuestionsCount): array
    {
        $submitted_stages = [];
        $stages = Campaign::STAGES;
        if ($campaign->isOldCampaign()) {
            $stages = Campaign::OLD_STAGES;
        }

        $skippedStagesData = $campaign->SubmittedCampaigns()
            ->where('entity_id', $entity->id)
            ->where('skip_status', 1)
            ->get(['type', 'skip_reason'])
            ->keyBy('type')
            ->toArray();

        foreach ($stages as $stage) {

            $isCompleted = isset($stage['completed']) ? true : in_array($stage['stage'], $submitted_types);

            // check if this stage hase skiped from submittedcampigns skip_status
            $isSkiped = isset($skippedStagesData[$stage['stage']]);
            $skipReason = $isSkiped ? $skippedStagesData[$stage['stage']]['skip_reason'] : "";

            if ($isSkiped) {
                $isCompleted = true;
            }
            $url = "/assessments/{$campaign->assessment->id}/{$campaign->id}/{$entity->id}?stage={$stage['stage']}";

            $pers = 0;

            if (!is_null($stage['stage'])) {
                $score = $this->answeredQuestionsNew($campaign, $entity, $stage['stage']);
                $pers = DataHelper::calculatePercentage($score, $assessmentQuestionsCount['fullCount']);
            }

            // set stage_id 4 to completed if stage 2 completed
            if ($stage['id'] == 4) {
                $hasStage4 = (bool) array_filter($submitted_stages, fn($r) => $r['stage'] == 2 && $r['completed'] == true);
                $isCompleted = $hasStage4;
            }

            if ($stage['id'] == 13 && $campaign->status == 0) {
                $isCompleted = true;
            }


            if ($campaign->isOldCampaign()) {
                if ($stage['stage'] == 4) {
                    $stage['stage'] = 9;
                }
            }
            $submitted_stages[] = [
                'id' => $stage['id'],
                'stage' => $stage['stage'],
                'name' => $stage['name'],
                'pers' => $pers,
                'completed' => $isCompleted,
                'skip_status' => $isSkiped,
                'skip_reason' => $skipReason,
                'url' => (array_key_exists('url', $stage) && $stage['url'] === null) ? null : $url,
            ];

            if ($campaign->isOldCampaign()) {
                unset($submitted_stages[count($submitted_stages) - 1]['skip_status']);
            }
        }

        return $submitted_stages;
    }

    public function createFileToken($filename): string
    {
        return md5("Download " . $filename);
    }

    /**
     * Check campaign status, if self assessment is scored on time or delayed beyond campaign answer duration
     * @param Campaign $campaign
     * @param Entity $entity
     * @param float $selfAssessmentProgress
     * @return boolean true if delay occured and false otherwise.
     */
    public function isDelayedEntityInCampaign(Campaign $campaign, Entity $entity, float $selfAssessmentProgress): bool
    {

        $campaignStartDate = Carbon::parse($campaign->start_date);
        $campaignEntity = $campaign->entities()->where('entity_id', $entity->id)->first();
        //set default to campaign values.
        $campaignDuration = $campaign->self_assessment_duration;
        $campaignDurationUnit = $campaign->self_assessment_duration_unit;
        //Get campaign entity value if available.
        if ($campaignEntity->self_assessment_duration) {
            $campaignDuration = $campaignEntity->self_assessment_duration;
            $campaignDurationUnit = $campaignEntity->self_assessment_duration_unit;
        }
        if ($campaignDurationUnit === DurationUnitEnum::WEEKS) {
            $campaignDurationEndDate = $campaignStartDate->addWeeks($campaignDuration);
        } else {
            $campaignDurationEndDate = $campaignStartDate->addDays($campaignDuration);
        }

        $today = Carbon::today();
        $campaignDurationEndDate = $campaignDurationEndDate->subDay();


        /*if($selfAssessmentProgress === 100) {
            $submittedEntitiesAfterEndDate = $this->campaigns->getSubmittedEntitiesInCampaignBeforeDate($campaign, $entity, $campaignDurationEndDate);
            if(!$submittedEntitiesAfterEndDate->isEmpty()) {
                return true;
            }
        }*/
        return !$this->isEntityFinishedCampaign($campaign, $entity) && $today > $campaignDurationEndDate;
    }

    /**
     * Calculate the total progress percentage of the campaign time line for the steps taken, each step should have a weight of 1, weighted score is calculated accordingly.
     * @param boolean $inductionMeeting represents whether induction meeting conducted or not.
     * @param float|null $selfAssessmentProgress percentage of answered self assessment questions.
     * @param float|null $assessorProgress percentage of answered assessor assessment questions.
     * @param boolean $intiateMeeting represents whether intiate meeting conducted or not.
     * @param float|null $advisorProgress percentage of answered advisor assessment questions.
     * @param float|null $masterAssessorProgress percentage of answered master assessor assessment questions.
     * @return float                          timeline progress score.
     */
    public function calculateTimelineProgressPercenteage(bool $inductionMeeting = null, float $selfAssessmentProgress = null, float $assessorProgress = null, bool $intiateMeeting = null, float $advisorProgress = null, float $masterAssessorProgress = null): float
    {
        $score_arr = [];

        if (!is_null($inductionMeeting)) {
            //$score_arr[] = intval($inductionMeeting);
        }
        //$score_arr[] = 1;

        if (!is_null($selfAssessmentProgress)) {
            $score_arr[] = DataHelper::calculateAverage($selfAssessmentProgress, 100);
        }

        if (!is_null($assessorProgress)) {
            $score_arr[] = DataHelper::calculateAverage($assessorProgress, 100);
        }

        if (!is_null($advisorProgress)) {
            $score_arr[] = DataHelper::calculateAverage($advisorProgress, 100);
        }

        if (!is_null($masterAssessorProgress)) {
            $score_arr[] = DataHelper::calculateAverage($masterAssessorProgress, 100);
        }

        if (!is_null($intiateMeeting)) {
            $score_arr[] = (int)$intiateMeeting;
        }
        //Log::info($score_arr);
        /*
        Divide the total number of score by 6 given 6 is the steps number
         */
        $progressScore = (array_sum($score_arr) / count($score_arr)) * 100;
        return floor($progressScore);
    }

    public function checkValidCampaignDetails(Campaign $campaign, int $entity_id): array
    {
        $start_date = $campaign->start_date;
        $end_date = $campaign->end_date;

        $count = $this->campaigns->checkDatesCollisions($start_date, $end_date, $entity_id, $campaign->id);

        return [
            'status' => $count == 0,
            'count' => $count
        ];
    }

    /**
     * Create new Campaign
     * @param array $attributes
     * @return Campaign
     */
    public function create(array $attributes): Campaign
    {
        $attributes['self_assessment_duration_unit'] = 1;

        $campaign = new Campaign();
        $translatableKeys = DataHelper::getTranslatableFieldsVariations($campaign->translatedAttributes, config('translatable.locales'));
        $allowedAttr = array_merge($translatableKeys, $campaign->getFillable());
        $campaignArgs = DataHelper::filterArrayWithKeys($attributes, $allowedAttr);
        $campaignArgs['added_by'] = auth('api')->user()->id;
        try {
            $campaign = $this->campaignFactory->create($campaignArgs);
        } catch (Exception $e) {
            Log::error($e);
        }
        return $campaign;
    }

    public function softDelete(int $id): bool
    {
        // $isDeleted = false;
        // try {
        //     $isDeleted = $this->campaigns->delete($id);

        // } catch(\Exception $e) {
        //     Log::error($e);
        // }
        // return $isDeleted;
        return false;
    }

    /**
     * Get entities assigned to this campaign.
     *
     * @param Campaign $campaign
     * @param User|null $currentUser
     * @return Collection|array
     */
    public function getCampaignEntities(Campaign $campaign, User $currentUser = null): Collection|array
    {
        $entities = $campaign->entities($currentUser)->get();
        $output = [];
        foreach ($entities as $entity) {
            $current_stage = $campaign->getCampaignStage($entity->id, $currentUser) + 1;
            if (
                !$currentUser
                || ($currentUser && $currentUser->isAssessor() && $campaign->isSelfAssessmentSubmitted($entity))
                || ($currentUser && $currentUser->isAdvisor())
                || ($currentUser && $currentUser->isExecutiveManager())
            ) {
                $output[] = $entity;
            }
        }

        return $output;
    }

    /**
     * Assign entities to campaign.
     *
     * @param Campaign $campaign
     * @param array $entities
     * @return array
     * @throws Exception
     * @throws Exception
     */
    public function assignCampaignEntities(Campaign $campaign, array $entities): array
    {
        $syncArray = [];

        foreach ($entities as $entityId) {
            //check if there is any campaign on this period as system can't create more than one campaign for the entity on the same time
            $validAttributes = $this->checkValidCampaignDetails($campaign, $entityId);
            if (!$validAttributes['status']) {
                $entity = $this->entities->find($entityId);
                throw new RuntimeException("There are another (" . $validAttributes['count'] . ") Campaigns through the duration from '" . $campaign->start_date . "' to '" . $campaign->end_date . "' for entity: " . $entity->name, 400);
            }
        }

        foreach ($entities as $entityId) {
            $syncArray[$entityId] = [
                'self_assessment_duration' => $campaign->self_assessment_duration,
                'self_assessment_duration_unit' => $campaign->self_assessment_duration_unit,
            ];

            //send an email for EC so he can come and answer
            /*$entity = $this->entities->find($entityId);
            $entityCoordinator = $entity->entityCoordinator;
            if($entityCoordinator){
                $entityCoordinator->notify(new CreateCampaign($campaign));
            }*/
        }
        return $campaign->entities()->sync($syncArray);
    }


    /**
     * Assign entities to campaign.
     *
     * @param Campaign $campaign
     * @param array $entities
     * @return array
     * @throws Exception
     * @throws Exception
     */
    public function assignCampaignEntitiesBulk(Campaign $campaign, array $entities): array
    {
        $syncArraylist = [];

        foreach ($entities as $entityId) {
            //check if there is any campaign on this period as system can't create more than one campaign for the entity on the same time
            $validAttributes = $this->checkValidCampaignDetails($campaign, $entityId);
            if (!$validAttributes['status']) {
                $entity = $this->entities->find($entityId);
                throw new RuntimeException("There are another (" . $validAttributes['count'] . ") Campaigns through the duration from '" . $campaign->start_date . "' to '" . $campaign->end_date . "' for entity: " . $entity->name, 400);
            }
        }


        foreach ($entities as $entityId) {
            $entity = Entity::find($entityId);
            $newCampaign = $this->duplicateCampaign($campaign->id, $entity);
            $syncArray =  [
                $entityId => [
                    'self_assessment_duration' => $newCampaign->self_assessment_duration,
                    'self_assessment_duration_unit' => $newCampaign->self_assessment_duration_unit,
                ]
            ];

            $newCampaign->entities()->sync($syncArray);
            $syncArraylist[$entityId] = $newCampaign->id;
        }
        return [
            "attached" => $syncArraylist,
            "detached" => [],
            "updated" => []
        ];
    }


    public function duplicateCampaign($campaign_id, $entity): Campaign
    {
        // Find the original Campaign
        $originalCampaign = Campaign::find($campaign_id);

        $ttt =  $entity->toArray();
        $names = $originalCampaign->getTranslationsArray();
        if (!$originalCampaign) {
            return null; // Handle the case where the Campaign does not exist
        }

        $attributes = $originalCampaign->toArray();
        $attributes['name:ar'] = $names['ar']['name'] . '_' . $entity->translations[0]['name'];
        $attributes['name:en'] = $names['en']['name'] . '_' . $entity->translations[1]['name'];

        $newCampaign = $this->create($attributes);

        return $newCampaign;
    }


    /**
     * Assign assessor to campaign or skip if already exists.
     *
     * @param Campaign $campaign
     * @param array $assessor
     * @return boolean
     */
    public function assignCampaignAssessorOrSkipOnDuplicateBulk(array $assessor): bool {}
    public function assignCampaignAssessorOrSkipOnDuplicate(Campaign $campaign, array $assessor): bool
    {

        DB::beginTransaction();
        foreach ($assessor['assessor_id'] as $value) {

            $users = $campaign->users()->where([
                'entity_id' => $assessor['entity_id'],
                'pillar_id' => $assessor['pillar_id'],
                'user_id' => $value,
            ])->get();

            if ($users->isEmpty()) {
                $campaign->users()->attach(
                    $value,
                    [
                        'entity_id' => $assessor['entity_id'],
                        'assessment_type' => 3,
                        'pillar_id' => $assessor['pillar_id'],
                    ]
                );
            } else {

                DB::rollBack();
                return false;
            }
        }
        DB::commit();
        return true;
    }

    /**
     * Notify Entity coordinators with campaign creation.
     * @param Campaign $campaign
     * @return
     */
    public function notifyEntityCoordinatorsWithCampaign(Campaign $campaign): void
    {
        $entities = $this->getCampaignEntities($campaign);
        foreach ($entities as $entity) {
            //send an email for EC so he can come and answer
            $entityCoordinator = $entity->entityCoordinator;
            if ($entityCoordinator) {
                $entityCoordinator->notify(new CreateCampaign($campaign, $entity));
            }
        }
    }

    /**
     * Assign assessors to campaign.
     *
     * @param Campaign $campaign
     * @param array $assessors
     * @return boolean
     * @throws Exception
     * @throws Exception
     */
    public function assignCampaignAssessors(Campaign $campaign, array $assessors): bool
    {

        $hasErrors = false;

        $assessment = $campaign->assessment;
        $pillars_count = count($assessment->pillars);
        $entities_count = count($campaign->entities);
        $requestEntities = []; //array of key: id of entity and value: count of pillars sent

        foreach ($assessors as $assessor) {

            switch ($assessor['assessment_type']) {
                default:
                case AssessmentType::DEEP_DIVE:

                    if (!array_key_exists($assessor['entity_id'], $requestEntities)) {
                        $requestEntities[$assessor['entity_id']] = 0;
                    }
                    if ($requestEntities[$assessor['entity_id']] != -1) {
                        $requestEntities[$assessor['entity_id']] += count($assessor['pillars']);
                        if ($pillars_count == $requestEntities[$assessor['entity_id']]) {
                            $requestEntities[$assessor['entity_id']] = -1;
                        }
                    }

                    foreach ($assessor['pillars'] as $pillar) {

                        $assessor['pillar_id'] = $pillar;

                        $assigned = $this->assignCampaignAssessorOrSkipOnDuplicate($campaign, $assessor);
                        if (!$assigned) {
                            throw new RuntimeException('duplicat attempt avoided to assign one of the users in ids provided  to entity with id ' . $assessor['entity_id'] . ' and pillar with id ' . $assessor['pillar_id']);
                        }
                    }

                    break;

                case AssessmentType::SELF_ASSESSMENT:
                    $requestEntities[$assessor['entity_id']] = -1;
                    break;
            }


            $this->campaignFactory->changeAssessmentType($campaign, $assessor['entity_id'], $assessor['assessment_type']);
        }

        if (count($requestEntities) != $entities_count) {
            throw new RuntimeException(trans('campaigns.assignassessors.failed') . ". {$entities_count} != " . count($requestEntities));
        }
        foreach ($requestEntities as $entity_id => $pillars_count) {
            if ($pillars_count != -1) {
                throw new \Exception(trans('campaigns.assignassessors.failed'));
            }
        }

        $this->notifyEntityCoordinatorsWithCampaign($campaign);
        $this->setStatus($campaign);
        return true;
    }




    /**
     * Assign assessors to campaign.
     *
     * @param Campaign $campaign
     * @param array $assessors
     * @return boolean
     * @throws Exception
     * @throws Exception
     */
    public function assignCampaignAssessorsBulk(array $assessors): bool
    {

        $hasErrors = false;
        // $action_name = LogType::actions["assign_campaign_assessor"];
        // $entities_count = count($campaign->entities);
        // $campaign_name_en = $campaign->translate('en')->name;
        // $campaign_name_ar = $campaign->translate('ar')->name;
        $requestEntities = [];

        foreach ($assessors as $assessor) {

            $newCampaign = Campaign::find($assessor['campaign_id']);

            $assessment = $newCampaign->assessment;
            $pillars_count = count($assessment->pillars);

            switch ($assessor['assessment_type']) {
                default:
                case AssessmentType::DEEP_DIVE:

                    if (!array_key_exists($assessor['entity_id'], $requestEntities)) {
                        $requestEntities[$assessor['entity_id']] = 0;
                    }
                    if ($requestEntities[$assessor['entity_id']] != -1) {
                        $requestEntities[$assessor['entity_id']] += count($assessor['pillars']);
                        if ($pillars_count == $requestEntities[$assessor['entity_id']]) {
                            $requestEntities[$assessor['entity_id']] = -1;
                        }
                    }

                    foreach ($assessor['pillars'] as $pillar) {

                        $assessor['pillar_id'] = $pillar;

                        $assigned = $this->assignCampaignAssessorOrSkipOnDuplicate($newCampaign, $assessor);
                        if (!$assigned) {
                            throw new RuntimeException('duplicat attempt avoided to assign user ');
                        }
                    }
                    break;
                case AssessmentType::SELF_ASSESSMENT:
                    $requestEntities[$assessor['entity_id']] = -1;
                    break;
            }

            $this->campaignFactory->changeAssessmentType($newCampaign, $assessor['entity_id'], $assessor['assessment_type']);

            // $this->notifyEntityCoordinatorsWithCampaign($newCampaign);
            $this->setStatus($newCampaign);
        }



        foreach ($requestEntities as $entity_id => $pillars_count) {
            if ($pillars_count != -1) {
                throw new \Exception(trans('campaigns.assignassessors.failed'));
            }
        }


        return true;
    }

    /**
     * Remove Entity from campaign
     * @param Campaign $campaign
     * @param Entity $entity
     * @return boolean
     */
    public function removeCampaignEntity(Campaign $campaign, Entity $entity): bool
    {
        $campaign->entities()->detach($entity->id);
        $campaign->users()->wherePivot('entity_id', '=', $entity->id)->detach();
        $campaign->submittedEntitiesInCampaign()->detach($entity->id);
        $campaign->entityRatings()->detach($entity->id);
        return true;
    }

    public function extendCampaignEntityAssessmentDuration(array $attributes, Campaign $campaign, Entity $entity): int
    {

        $current_stage = $campaign->getCampaignStage($entity->id, auth()->user()) + 1;

        if ($current_stage == 1) {

            if ($campaign->isSelfAssessmentSubmitted($entity)) {
                throw new RuntimeException(trans('campaigns.extendselfduration.selfsubmitted'));
            }

            DB::table('campaigns')->where('id', '=', $campaign->id)->update(array('self_assessment_duration' =>  $attributes['self_assessment_duration']));
            return $campaign->entities()->where('entity_id', $entity->id)->update($attributes);
        } else {

            $max_stage = SelfAssessmentDurationStage::where('campaign_id', $campaign->id)->where('entity_id', $entity->id)->max('stage');

            SelfAssessmentDurationStage::updateOrCreate(
                [
                    'campaign_id' => $campaign->id,
                    'entity_id' => $entity->id,
                    'stage' => $max_stage
                ],
                ['self_assessment_duration' => $attributes['self_assessment_duration']]
            );



            return $campaign->entities()->where('entity_id', $entity->id)->update($attributes);
        }
    }

    public function find(int $campaignID): Campaign
    {
        try {
            return $this->campaigns->find($campaignID);
        } catch (Exception $e) {
            throw new RuntimeException("Campaign not found!", 404);
        }
    }

    public function findWithTrashed(int $id)
    {
        return $this->campaigns->withTrashed()->find($id);
    }

    public function cancelCampaign(Campaign $campaign): void
    {
        if ($campaign->status == 0)
            throw new RuntimeException('Can not cancel inactive campaign', 404);


        if ($campaign->status == 1) {
            $campaign->status = 3;
            $campaign->save();
        }
    }

    public function setStatus(Campaign $campaign): void
    {
        $start_date = (new Carbon($campaign->start_date));
        $end_date = (new Carbon($campaign->end_date));
        $today = (Carbon::today());

        //active if today is between start and end date
        if ($today >= $start_date && $today <= $end_date) {
            $campaign->status = 1;
        } else {
            $campaign->status = 0;
        }
        $campaign->save();
    }

    public function updateExpiredCampaignStatus(): void
    {
        $numberOfExpiredCampaigns = DB::table('campaigns')->where('end_date', '<', Carbon::today())->where('status', '=', 1)->update(array('status' => 0));
        error_log("Number of Expired Campaigns - " . $numberOfExpiredCampaigns);
    }

    public function getAllActiveCampaigns(): \Illuminate\Support\Collection
    {
        $campaigns = $this->campaigns->where('end_date', '>', Carbon::today())->where('status', '=', 1)->with(['entities'])->get();
        error_log("Number of active Campaigns - " . $campaigns->count());
        return $campaigns;
    }



    public function checkCampaignNameExists(string $name, string $locale = '', array $except = array()): bool
    {
        return $this->campaignTranslations->checkCampaignNameExists($name, $locale, $except)->count() > 0;
    }

    /**
     * Get Evidences per campaign per entity per pillar.
     * @param Campaign $campaign
     * @param Entity $entity
     * @param Pillar $pillar
     * @return array    $evidences
     */
    public function getCampaginEntityEvidencesPerPillars(Campaign $campaign, Entity $entity, Model $pillar, $stage = null): array
    {
        $evidences = $pillar->evidences;
        $evidencesOutput = [];
        foreach ($evidences as $evidence) {
            $singleEvidence = $evidence->toArray();
            $singleEvidence['entry_comment'] = '';
            $singleEvidence['assessor_comment'] = '';
            $singleEvidence['entry_files'] = '';
            $singleEvidence['need_to_add'] = 0;
            $singleEvidence['translations'] = $evidence['translations'];
            $campaignEntityEvidenceEntry = $evidence->evidenceEntries()->where(['entity_id' => $entity->id, 'campaign_id' => $campaign->id])->first();
            if ($campaignEntityEvidenceEntry) {
                $singleEvidence['entry_comment'] = (!is_null($campaignEntityEvidenceEntry->comment)) ? $campaignEntityEvidenceEntry->comment : '';
                $singleEvidence['assessor_comment'] = (!is_null($campaignEntityEvidenceEntry->assessor_comment)) ? $campaignEntityEvidenceEntry->assessor_comment : '';
                $singleEvidence['need_to_add'] = (!is_null($campaignEntityEvidenceEntry->need_to_add)) ? $campaignEntityEvidenceEntry->need_to_add : '';
                if ($stage == 1 || $stage == 2) {
                    $singleEvidence['entry_files'] = $campaignEntityEvidenceEntry->evidenceEntryFiles()->where('rate_type', 1)->get()->toArray();
                } else {
                    $singleEvidence['entry_files'] = $campaignEntityEvidenceEntry->evidenceEntryFiles->toArray();
                }
            }
            $evidencesOutput[] = $singleEvidence;
        }
        return $evidencesOutput;
    }

    public function assignCampaignEntityUserOrSkipOnDuplicate(Campaign $campaign, array $entityUser): bool
    {
        $users = $campaign->entityUsers($entityUser['entity_id'])->where([
            'pillar_id' => $entityUser['pillar_id'],
            'user_id' => $entityUser['user_id'],
        ])->get();
        if ($users->isEmpty()) {
            //reset submission for this user
            $this->resetSubmission($campaign, $entityUser['entity_id'], $entityUser['user_id']);

            $campaign->entityUsers()->attach(
                $entityUser['user_id'],
                [
                    'entity_id' => $entityUser['entity_id'],
                    'pillar_id' => $entityUser['pillar_id'],
                ]
            );

            return true;
        }

        return false;
    }

    public function deAssignCampaignEntityUser(Campaign $campaign, array $entityUser): bool
    {
        $users = $campaign->entityUsers($entityUser['entity_id'])->where([
            'user_id' => $entityUser['user_id'],
        ])->get();
        if (!$users->isEmpty()) {
            //reset user submission on this campaign for this entity
            $this->resetSubmission($campaign, $entityUser['entity_id'], $entityUser['user_id']);

            $campaign->entityUsers($entityUser['entity_id'])->detach(
                $entityUser['user_id']
            );

            return true;
        }

        return false;
    }

    public function resetSubmission($campaign, $entity_id, $user_id)
    {
        return $campaign->submissions($entity_id, $user_id)->delete();
    }

    /**
     * @param Campaign $campaign
     * @param Entity|null $entity
     * @return Collection
     * @throws AuthorizationException
     */
    public function getPillars(Campaign $campaign, Entity $entity = null): Collection
    {
        /** @var User|null $currentUser */
        $currentUser = auth('api')->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }
        if ($currentUser->isEntityUser() || $currentUser->isAssessor()) {
            $pillars = $currentUser->pillars($campaign->id, $entity);
        } else {
            $pillars = $campaign->assessment->pillars();
        }

        if ($pillars->count()) {
            return $pillars->get();
        }

        throw new RuntimeException("No pillars assigned to this assessment!", 500);
    }

    public function disabledCampaign(Campaign $campaign, Entity $entity, User $forUser): array
    {
        $stages = $campaign->getCampaignAllStages($entity->id, $forUser);
        if (!$this->validateSelfAssessmentDuration($campaign, $entity)) {
            $stages['self'] = 1;
        }
        if ($campaign->status == 0) {
            $stages['self'] = 1;
            $stages['assessor'] = 1;
            $stages['advisor'] = 1;
            $stages['maturity'] = 1;
        }

        return $stages;
    }

    public function answeredQuestions(Campaign $campaign, Entity $entity, array $type, User $user = null)
    {
        $user_id = $user->id ?? 0;
        return $this->ratings->getCampaignEntityRatings($campaign->id, $entity->id, $type, $user_id)->count();
    }

    public function answeredQuestionsNew(Campaign $campaign, Entity $entity, $type, User $user = null)
    {
        $user_id = $user->id ?? 0;
        return $this->ratings->getCampaignEntityRatingsNew($campaign->id, $entity->id, $type, $user_id)->count();
    }

    public function getFinalSubmissionDate(Campaign $campaign, Entity $entity)
    {
        $assessment_type = $this->getAssessmentType($campaign, $entity);
        $submissionDate = "";

        if ($assessment_type == AssessmentType::DEEP_DIVE) {
            $submissionDate = $this->campaigns->getSelfAssessmentSubmissionDate($campaign, $entity);
        } else if ($assessment_type == AssessmentType::SELF_ASSESSMENT) {
            $submissionDate = $this->campaigns->getMaturityAssessmentSubmissionDate($campaign, $entity);
        }

        if (!empty($submissionDate) && is_object($submissionDate)) {
            $submissionDate = $submissionDate->toDateTimeString();
        }

        return $submissionDate;
    }

    public function getSelfAssessmentSubmissionDate(Campaign $campaign, Entity $entity, $withDay = false): string
    {
        if ($submissionDate = $this->campaigns->getSelfAssessmentSubmissionDate($campaign, $entity)) {
            $submissionDate_unix = strtotime($submissionDate);
            if ($withDay) {
                $day = date("d", $submissionDate_unix) . " ";
            } else {
                $day = "";
            }
            return $day . trans("report.months." . date("n", $submissionDate_unix)) . " " . date("Y", $submissionDate_unix);
        }
        return "";
    }

    public function getMaturityAssessmentSubmissionDate(Campaign $campaign, Entity $entity, $withDay = false): string
    {
        if ($submissionDate = $this->campaigns->getMaturityAssessmentSubmissionDate($campaign, $entity)) {
            $submissionDate_unix = strtotime($submissionDate);
            if ($withDay) {
                $day = date("d", $submissionDate_unix) . " ";
            } else {
                $day = "";
            }
            return $day . trans("report.months." . date("n", $submissionDate_unix)) . " " . date("Y", $submissionDate_unix);
        }
        return "";
    }

    public function skipStage(Campaign $campaign, Entity $entity, string $reason, $stage): void
    {
        $this->submittedCampaignsFactory->skipStage($campaign, $entity->id, $reason, $stage);
    }
    public function skipAdvisor(Campaign $campaign, Entity $entity, string $reason): void
    {
        //save skip advisor status and reason
        $this->campaignFactory->saveSkipAdvisor($campaign, $entity->id, $reason);

        //make it submitted for advisor stage
        /** @var User|null $currentUser */
        $currentUser = auth("api")->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }

        $args = [
            'campaign_id' => $campaign->id,
            'user_id' => $currentUser->id,
            'entity_id' => $entity->id,
            'type' => RatingType::ADVISOR
        ];
        $this->submittedCampaignsFactory->create($args);
    }

    public function getAssessmentType(Campaign $campaign, Entity $entity)
    {
        $campaignWithInduction = $campaign->getInductionDetails($entity->id)->get()->first();
        if ($campaignWithInduction) {
            return $campaignWithInduction->pivot->assessment_type;
        }

        return null;
    }

    public function saveInductionDetails(Campaign $campaign, Entity $entity, array $inductionDetails): int
    {
        $allowedAttr = ['induction_meeting_date', 'induction_meeting_attendees', 'induction_meeting_notes', 'finished_at', 'finished_score'];
        $inductionArgs = DataHelper::filterArrayWithKeys($inductionDetails, $allowedAttr);
        if (!empty($inductionDetails['induction_meeting_file']) && is_file($inductionDetails['induction_meeting_file'])) {
            $inductionArgs['induction_meeting_file'] = $this->uploadInductionFile($inductionDetails['induction_meeting_file'], $campaign, $entity);
        }
        return $this->campaignFactory->saveInductionDetails($campaign, $entity->id, $inductionArgs);
    }

    public function uploadInductionFile($file, Campaign $campaign, Entity $entity): string
    {
        $fileName = $entity->id . "." . $file->getClientOriginalExtension();
        $file->storeAs('inductions/' . $campaign->id, $fileName);
        return $fileName;
    }

    public function validateSelfAssessmentDuration(Campaign $campaign, Entity $entity): bool
    {
        $campaignStartDate = Carbon::parse($campaign->start_date);
        $campaignEntity = $campaign->entities()->where('entity_id', $entity->id)->first();
        //set default to campaign values.
        $campaignDuration = $campaign->self_assessment_duration;
        $campaignDurationUnit = $campaign->self_assessment_duration_unit;
        //Get campaign entity value if available.
        if ($campaignEntity->pivot->self_assessment_duration) {
            $campaignDuration = $campaignEntity->pivot->self_assessment_duration;
            $campaignDurationUnit = $campaignEntity->pivot->self_assessment_duration_unit;
        }
        if ($campaignDurationUnit === DurationUnitEnum::WEEKS) {
            $campaignDurationEndDate = $campaignStartDate->addWeeks($campaignDuration);
        } else {
            $campaignDurationEndDate = $campaignStartDate->addDays($campaignDuration);
        }

        $today = Carbon::today();
        return $today < $campaignDurationEndDate;
    }

    public function getSelfAssessmentDurationFromDate(Campaign $campaign, $theDate): int
    {
        $today = Carbon::today();
        $theDateCarbon = Carbon::createFromFormat('Y-m-d', $theDate);
        if ($theDateCarbon->format("Y-m-d") > $campaign->end_date) {
            throw new RuntimeException(trans('campaigns.extendselfduration.exceedcampaignenddate'), 400);
        }

        if ($theDateCarbon <= $today) {
            throw new RuntimeException(trans('campaigns.extendselfduration.notbeforetoday'), 400);
        }

        return $theDateCarbon->addDay()->diffInDays($campaign->start_date);
    }

    public function getsubmittedEntitiesCountInCampaign(Campaign $campaign): int
    {
        //check if this
        $entities = $this->campaigns->getAllSubmittedEntitiesInCampaign($campaign);
        $count = 0;
        foreach ($entities as $entity) {
            if ($this->isEntityFinishedCampaign($campaign, $entity)) {
                $count++;
            }
        }
        return $count;
    }

    public function isEntityFinishedCampaign(Campaign $campaign, Entity $entity): bool
    {
        //get assessment_type
        $campaignEntity = $campaign->getInductionDetails($entity->id)->get()->first();
        $assessment_type = $campaignEntity->pivot->assessment_type;
        //$induction_conducted = isset($campaignEntity->pivot->induction_meeting_date);
        //if($induction_conducted){
        if ($assessment_type == AssessmentType::SELF_ASSESSMENT) {
            return $this->campaigns->isEntitySubmittedSelf($campaign, $entity);
        }

        if ($assessment_type == AssessmentType::DEEP_DIVE) {
            if ($campaign->isOldCampaign()) {
                return $this->campaigns->isEntitySubmittedMaturity($campaign, $entity);
            } else {
                return $this->campaigns->isEntitySubmittedMaturityNew($campaign, $entity);
            }
        }
        //}

        return false;
    }

    /**
     * get induction meeting date for entity on campaign
     * @param Campaign $campaign
     * @param Entity $entity
     * @return string induction meeting date in format 1 يناير 2019
     */
    public function inductionMeetingDate(Campaign $campaign, Entity $entity): string
    {
        $campaign_entity = $campaign->getInductionDetails($entity->id)->get()->first();

        $inductionDate = $campaign_entity->pivot->induction_meeting_date;
        if (!empty($inductionDate)) {
            $inductionDate_unix = strtotime($inductionDate);

            $date_array = [];
            $date_array[] = date("d", $inductionDate_unix);
            $date_array[] = trans("report.months." . date("n", $inductionDate_unix));
            $date_array[] = date("Y", $inductionDate_unix);
            return implode(' ', $date_array);
        }

        return "-";
    }

    public function lastSubmittedEntities(array $params = []): array
    {
        $filters = $params['filters'] ?? [];

        $results = DB::table('campaign_entity')
            ->whereRaw('finished_at IS NOT NULL')
            ->orderBy('finished_at', 'DESC');

        $duration_unit = "";
        $duration = "";
        $type = "";

        if (!empty($filters)) {
            foreach ($filters as $filter) {
                if ($filter['field'] === 'duration_unit') {
                    $duration_unit = $filter['value'];
                }
                if ($filter['field'] === 'duration') {
                    $duration = $filter['value'];
                }
                if ($filter['field'] === 'type') {
                    $filter['value'] = strtolower($filter['value']);
                    $types = [
                        "sa" => AssessmentType::SELF_ASSESSMENT,
                        "dd" => AssessmentType::DEEP_DIVE
                    ];
                    $type = (array_key_exists($filter['value'], $types)) ? $filter['value'] : "sa";
                    $type = $types[$type];
                }
            }
        }

        if (!empty($type)) {
            $results = $results->where("assessment_type", "=", $type);
        }

        if (!empty($duration_unit) && !empty($duration)) {
            $from = Carbon::now();
            $to = Carbon::now();

            if ($duration_unit === 'day') {
                $from->subDays($duration);
            } else if ($duration_unit === 'week') {
                $from->subWeeks($duration);
            } else if ($duration_unit === 'month') {
                $from->subMonths($duration);
            } else if ($duration_unit === 'year') {
                $from->subYears($duration);
            }

            $results = $results
                ->where('finished_at', '>=', $from->format('Y-m-d h:i:s'))
                ->where('finished_at', '<=', $to->format('Y-m-d h:i:s'));
        }

        $count = $results->count();
        $results = $results->limit(20)->get();
        return ['results' => $results, 'count' => $count];
    }

    public function getCampaignYears(): array
    {
        return $this->campaigns->getCampaignYears();
    }

    public function getCampaignEntityReportTypes(Campaign $campaign, Entity $entity, User $user): array
    {
        $types = [];

        $assessment_type = $this->getAssessmentType($campaign, $entity);
        $finished = $this->isEntityFinishedCampaign($campaign, $entity);

        if ($finished) {
            if ($assessment_type == AssessmentType::SELF_ASSESSMENT) {
                $types[] = ReportType::SA_PDF;
            } else if ($assessment_type == AssessmentType::DEEP_DIVE) {
                $types[] = ReportType::DD_PDF;
            }

            $types[] = ReportType::FULL_CSV;

            if ($user->isAdmin()) {
                $types[] = ReportType::FINAL_CSV;
            }
        }

        return $types;
    }
}
