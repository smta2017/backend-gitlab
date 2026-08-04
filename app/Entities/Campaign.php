<?php

namespace App\Entities;

use Astrotomic\Translatable\Translatable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use App;
use App\Enums\Role;
use App\SelfAssessmentDurationStage;

/**
 * Class Campaign.
 *
 * @property mixed $start_date
 * @property mixed $end_date
 * @property mixed $self_assessment_duration_unit
 * @property mixed $self_assessment_duration
 * @property mixed $id
 * @property mixed $status
 * @property mixed $assessment
 * @property mixed $entities
 *
 * @package namespace App\Entities;
 */
class Campaign extends Model implements Transformable
{
    use TransformableTrait, Translatable, SoftDeletes;
    const OLD_CAMPAIGN = '2025-03-20';
    const OLD_REPORT_YEAR = '2026-01-01';

    const STAGES = [
        [
            "id" => 1,
            "name" => "اللقاء التعريفي",
            "stage" => null,
            "completed" => true,
            "url" => null
        ],
        [
            "id" => 2,
            "name" => "رفع الوثائق",
            "stage" => 1,
        ],
        [
            "id" => 3,
            "name" => "تقييم المُقَيِّم",
            "stage" => 2,
        ],
        [
            "id" => 4,
            "name" => "الاجتماع الأوَّليّ",
            "stage" => null
        ],
        [
            "id" => 5,
            "name" => "رفع الوثائق الاضافية",
            "stage" => 3
        ],
        [
            "id" => 6,
            "name" => "تقييم المُقَيِّم الرئيسي",
            "stage" => 4
        ],
        [
            "id" => 7,
            "name" => "المراجعة من قبل مستشار الجهاز",
            "stage" => 5
        ],
        [
            "id" => 8,
            "name" => "رفع الملاحظات",
            "stage" => 6
        ],
        [
            "id" => 9,
            "name" => "مراجعه الملاحظات",
            "stage" => 7
        ],
        [
            "id" => 10,
            "name" => "مراجعه الجوده",
            "stage" => 8
        ],
        [
            "id" => 11,
            "name" => "المراجعة من قبل رئيس المُقَيِّمين",
            "stage" => 9
        ],
        [
            "id" => 12,
            "name" => "المراجعة من قبل المدير التنفيذي",
            "stage" => 10
        ],
        [
            "id" => 13,
            "name" => "مكتمل",
            "stage" => null,
            "url" => null
        ],
    ];
    const OLD_STAGES = [
        [
            "id" => 1,
            "name" => "اللقاء التعريفي",
            "stage" => null,
            "completed" => true,
            "url" => null
        ],
        [
            "id" => 2,
            "name" => "التقييم الذاتي",
            "stage" => 1,
        ],
        [
            "id" => 3,
            "name" => "تقييم المُقَيِّم",
            "stage" => 2,
        ],
        [
            "id" => 4,
            "name" => "الاجتماع الأوَّليّ",
            "stage" => null
        ],
        [
            "id" => 5,
            "name" => "المراجعة من قبل مستشار الجهاز",
            "stage" => 3
        ],
        [
            "id" => 6,
            "name" => "المراجعة من قبل رئيس المُقَيِّمين",
            "stage" => 4
        ],
        [
            "id" => 13,
            "name" => "مكتمل",
            "stage" => 11,
            "url" => null
        ]
    ];
    public $entity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['start_date', 'end_date', 'self_assessment_duration', 'self_assessment_duration_unit', 'assessment_id', 'added_by'];

    public $translatedAttributes = ['name'];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    protected $appends = ['self_end_date'];

    public function getSelfEndDateAttribute(): string
    {
        $campaignDuration = $this->self_assessment_duration;
        if (!empty($this->entity)) {
            $has_stages = SelfAssessmentDurationStage::where('campaign_id', $this->id)->where('entity_id', $this->entity->id)->exists();
            if ($has_stages) {
                $max_stage = SelfAssessmentDurationStage::where('campaign_id', $this->id)->where('entity_id', $this->entity->id)->max('stage');
                $campaignDuration = SelfAssessmentDurationStage::where('campaign_id', $this->id)->where('entity_id', $this->entity->id)->where('stage', $max_stage)->first()['self_assessment_duration'] ?? 0;
            } else {
                $campaignEntity = $this->entities()->where('entity_id', $this->entity->id)->first();
                if ($campaignEntity->pivot->self_assessment_duration) {
                    $campaignDuration = $campaignEntity->pivot->self_assessment_duration;
                }
            }
        }
        return Carbon::parse($this->start_date)->setTimezone('Asia/Riyadh')->addDays($campaignDuration)->subDay()->format('Y-m-d');
    }

    /**
     * Get the assessment that owns the campaign.
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * The entities that belong to the campaign.
     */
    public function entities(User $currentUser = null): BelongsToMany
    {
        if ($currentUser && $currentUser->isAssessor()) {
            return $this->belongsToMany(Entity::class, 'campaign_user')
                ->where('user_id', '=', $currentUser->id)
                ->groupBy('entity_id');
        }

        $return = $this->belongsToMany(Entity::class)->withPivot('induction_meeting_date', 'induction_meeting_attendees', 'induction_meeting_notes', 'induction_meeting_file', 'intiate_meeting_conducted', 'self_assessment_duration', 'self_assessment_duration_unit', 'assessment_type', 'finished_at', 'finished_score')->withTimestamps();
        if ($currentUser && $currentUser->isAdvisor()) {
            $return = $return->where("advisor_id", "=", $currentUser->id);
        }
        if ($currentUser && $currentUser->isEntityCoordinator()) {
            $return = $return->where("entity_coordinator_id", "=", $currentUser->id);
        }
        return $return;
    }

    /**
     * The entities that belong to the campaign with trashed entities.
     */
    public function entitiesWithTrashed(User $currentUser = null)
    {
        if ($currentUser && $currentUser->isAssessor()) {
            return $this->belongsToMany(Entity::class, 'campaign_user')
                ->withTrashed()
                ->where('user_id', '=', $currentUser->id)
                ->groupBy('entity_id');
        }

        return $this->belongsToMany(Entity::class)->withTrashed()->withPivot('induction_meeting_date', 'induction_meeting_attendees', 'induction_meeting_notes', 'induction_meeting_file', 'intiate_meeting_conducted', 'self_assessment_duration', 'self_assessment_duration_unit', 'assessment_type', 'finished_at', 'finished_score')->withTimestamps();
    }

    public function getInductionDetails(int $entity_id): BelongsToMany
    {
        return $this->belongsToMany(Entity::class)
            ->withPivot('induction_meeting_date', 'induction_meeting_attendees', 'induction_meeting_notes', 'induction_meeting_file', 'intiate_meeting_conducted', 'self_assessment_duration', 'self_assessment_duration_unit', 'assessment_type', 'skip_reason', 'skip_status', 'finished_at', 'finished_score')
            ->withTimestamps()
            ->where('entity_id', '=', $entity_id);
    }

    /**
     * The users that belong to the campaign.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('entity_id', 'pillar_id', 'assessment_type');
    }

    /**
     * get entity users related to this campaign
     * @param int $entity_id
     *
     * @return BelongsToMany
     */
    public function entityUsers(int $entity_id = 0): BelongsToMany
    {
        $campaign_id = $this->id;
        $return = $this->belongsToMany(User::class)->with(['pillars' => function ($q) use ($campaign_id) {
            $q->where('campaign_id', $campaign_id);
        }])->where('role_id', '=', Role::ENTITY_USER);
        if (!empty($entity_id)) {
            $return = $return->where('entity_id', '=', $entity_id);
        }
        $return = $return->groupBy('user_id');
        return $return;
    }

    /**
     * get Assessors related to this campaign
     * @param int $entity_id
     *
     * @return BelongsToMany
     */
    public function entityAssessors(int $entity_id = 0): BelongsToMany
    {
        $campaign_id = $this->id;
        $return = $this->belongsToMany(User::class)->with(['pillars' => function ($q) use ($campaign_id) {
            $q->where('campaign_id', $campaign_id);
        }])->where('role_id', '=', Role::ASSESSOR);
        if (!empty($entity_id)) {
            $return = $return->where('entity_id', '=', $entity_id);
        }
        $return = $return->groupBy('user_id');
        return $return;
    }

    /**
     * Entities that have submitted scores to the campaign.
     */
    public function submittedEntitiesInCampaign(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'submittedcampaigns', 'campaign_id', 'entity_id')->withTimestamps();
    }

    public function getCampaignStage(int $entityID, User $user = null): ?int
    {
        $submittedEntityCampaignStages = $this->hasMany(SubmittedCampaigns::class)
            ->where('entity_id', '=', $entityID)
            ->whereHas('creator', function ($query) {
                $query->where('role_id', '!=', Role::ENTITY_USER);
            })
            //->where('type', '!=', 5)
            ->orderBy('id', 'DESC')
            ->limit(1);
        if ($submittedEntityCampaignStages->count() <= 0) {
            return 0;
        }

        $submittedEntityCampaignStages = $submittedEntityCampaignStages->get();
        $lastStage = $submittedEntityCampaignStages[0]->type;
        if ($lastStage == 2) {
            $entity = Entity::withTrashed()->find($entityID);
            if (!$this->isAssessorAssessmentSubmitted($entity, $user)) {
                // $lastStage = 1;
            }
        }



        return $lastStage;
    }

    public function getCampaignStageEntityUser(int $entityID, User $user = null): ?int
    {
        $submittedEntityCampaignStages = $this->hasMany(SubmittedCampaigns::class)
            ->where('entity_id', '=', $entityID)
            //->where('type', '!=', 5)
            ->orderBy('id', 'DESC')
            ->limit(1);
        if ($submittedEntityCampaignStages->count() <= 0) {
            return 0;
        }

        $submittedEntityCampaignStages = $submittedEntityCampaignStages->get();
        $lastStage = $submittedEntityCampaignStages[0]->type;

        return $lastStage;
    }

    public function isEntityUserSubmit(int $entityID, User $entityUser = null): bool
    {
        $stage = $this->getCampaignStageEntityUser($entityID, $entityUser);
        $count = 0;
        if ($entityUser && $entityUser->isEntityUser()) {
            $count = $this->hasMany(SubmittedCampaigns::class)
                ->where('entity_id', '=', $entityID)
                ->where('user_id', '=', $entityUser->id)
                ->where('type', '=', $stage)
                ->count();
        }

        return $count > 0;
    }

    public function isEntityCoordinatorSubmit(int $entityID, User $entityco = null): bool
    {
        $count = 0;
        if ($entityco && $entityco->isEntityCoordinator()) {
            $count = $this->hasMany(SubmittedCampaigns::class)
                ->where('entity_id', '=', $entityID)
                ->where('user_id', '=', $entityco->id)
                ->where('type', '=', 1)
                ->count();
        }

        return $count > 0;
    }

    public function isAssessorSubmit(int $entityID, User $user = null): bool
    {
        $count = 0;
        if ($user && $user->isAssessor()) {
            $count = $this->hasMany(SubmittedCampaigns::class)
                ->where('entity_id', '=', $entityID)
                ->where('user_id', '=', $user->id)
                ->where('type', '=', 2)
                ->count();
        }

        return $count > 0;
    }

    public function isSelfAssessmentSubmitted(Entity $entity, User $user = null): bool
    {
        if (empty($user)) {
            $user = $entity->entityCoordinator;
        }
        return $user &&
            (
                $this->isEntityUserSubmit($entity->id, $user) ||
                $this->isEntityCoordinatorSubmit($entity->id, $user)
            );
    }

    public function isAssessorAssessmentSubmitted(Entity $entity, User $user = null): bool
    {
        if (!empty($user) && $user->isAssessor()) {
            return $this->isAssessorSubmit($entity->id, $user);
        }

        //get all assessors that submitted and compare it with real number of assessors that should answer
        $submissions = $this->getAssessorsSubmittionCount($entity->id);
        $fullNumberOfAssessors = count($this->entityAssessors($entity->id)->get());
        return $submissions == $fullNumberOfAssessors;
    }
    public function isOldReport()
    {

        if (Carbon::parse($this->created_at)->gt(Carbon::parse(Campaign::OLD_REPORT_YEAR))) {
            // retuen created_at year
            return Carbon::parse($this->created_at)->year;
        }
        return false;
    }
    public function isOldCampaign(): bool
    {
        if (Carbon::parse($this->created_at)->lt(Carbon::parse(Campaign::OLD_CAMPAIGN))) {
            return true;
        }
        return false;
    }

    public function getCampaignAllStages(int $entityID, User $entityUser = null): array
    {
        $entityUserSubmit = $this->isEntityUserSubmit($entityID, $entityUser);
        $stage = $this->getCampaignStage($entityID, $entityUser);
        $submitted = [
            'self' => 0,
            'assessor' => 0,
            'advisor' => 0,
            'maturity' => 0,
            'current_stage' => $stage + 1
        ];

        $stage = $submitted['current_stage'];

        if ($stage == 1 && $entityUserSubmit) {
            $submitted['self'] = 1;
        } else if ($stage >= SubmittedCampaigns::FINAL_STAGE) {
            $entity = Entity::withTrashed()->find($entityID);
            if ($this->isSelfAssessmentSubmitted($entity, $entityUser)) {
                $submitted['self'] = 1;
            }
        } else if ($stage == 2) {
            $submitted['self'] = 1;
            $submitted['assessor'] = 1;
        } else if ($stage == 3) {
            ($entityUserSubmit) ? $submitted['self'] = 1 : $submitted['self'] = 0;
            $submitted['assessor'] = 1;
            $submitted['advisor'] = 1;
        } else if ($stage == SubmittedCampaigns::FINAL_STAGE_OLD) {
            $submitted['self'] = 1;
            $submitted['assessor'] = 1;
            $submitted['advisor'] = 1;
            $submitted['maturity'] = 1;
        } else if ($stage == 6) {
            ($entityUserSubmit) ? $submitted['self'] = 1 : $submitted['self'] = 0;
        } else if ($stage == SubmittedCampaigns::FINAL_STAGE) {
            $submitted['self'] = 1;
            $submitted['assessor'] = 1;
            $submitted['advisor'] = 1;
            $submitted['maturity'] = 1;
        }
        if (!$this->isOldCampaign()) {
            $submitted['submitted_stages'] = $this->SubmittedCampaigns->pluck('type')->toArray();
        }


        return $submitted;
    }

    public function SubmittedCampaigns(): HasMany
    {
        return $this->hasMany(SubmittedCampaigns::class, 'campaign_id', 'id');
    }

    /**
     * Rating evaluations of entities in campaign
     */
    public function entityRatings(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'ratings', 'campaign_id', 'entity_id')->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "added_by", "id");
    }

    public function scopeOrderByTranslation($query, $locale = "", $orderField, $orderType = 'ASC')
    {
        $translationTable = $this->getTranslationsTable();
        $table = $this->getTable();

        if (empty($locale)) {
            $locale = App::getLocale();
        }
        if (in_array($orderField, $this->translatedAttributes)) {
            return $query->join("{$translationTable} as t", "t.{$this->getRelationKey()}", "=", "{$table}.id")
                ->where('locale', $locale)
                ->select("{$table}.*")
                ->orderBy("t.{$orderField}", $orderType);
        }

        if (in_array($orderField, $this->fillable) || in_array($orderField, ['id', 'created_at', 'updated_at'])) {
            return $query->orderBy($orderField, $orderType);
        }
    }

    public function getEntityUsersSubmittionCount(int $entityID): int
    {
        return $this->hasMany(SubmittedCampaigns::class)
            ->where('entity_id', '=', $entityID)
            ->where('type', '=', 5)->count();
    }

    public function getAssessorsSubmittionCount(int $entityID): int
    {
        return $this->hasMany(SubmittedCampaigns::class)
            ->where('entity_id', '=', $entityID)
            ->where('type', '=', 2)->count();
    }

    public function submissions($entityID, $userID): HasMany
    {
        return $this->hasMany(SubmittedCampaigns::class)
            ->where('entity_id', '=', $entityID)
            ->where('user_id', '=', $userID);
    }
}
