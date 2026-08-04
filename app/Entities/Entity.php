<?php

namespace App\Entities;

use App\Enums\Role as RoleEnum;
use Astrotomic\Translatable\Translatable;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\App;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

/**
 * Class Entity.
 *
 * @property mixed $id
 * @property mixed $code
 * @property mixed $name
 * @property mixed $shortname
 * @property mixed $address
 * @property mixed $employees_number
 * @property mixed $onboarding_date
 * @property mixed $include_beneficiary_experience
 * @property mixed $advisor
 * @property User $entityCoordinator
 * @property BelongsToMany $campaigns
 * @property HasMany $campaignsScores
 * @property HasMany $trainings
 * @property BelongsToMany $users
 * @property BelongsToMany $activeCampaign
 * @package namespace App\Entities;
 */
class Entity extends Model implements Transformable
{
    use TransformableTrait, Translatable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */

    // use LogsActivity;

    public $log_columns = [
        "code",
        "email",
        "name_ar",
        "name_en",
        "id_number",
        "sync_status",
        "entity_coordinator_id",
        "last_name",
        "first_name",
        "updated_at",
        "employees_number",
        'onboarding_date',
        'address_ar',
        'address_en',
        'shortname_ar',
        'shortname_en',
        'advisor_id',
        'advisor_first_name',
        'advisor_last_name',
        'advisor_email',
        'entity_type_id',

    ];

    public $table = 'entities';
    protected $fillable = ['id', 'code', 'sync_status', 'code_lookup', 'employees_number', 'onboarding_date', 'include_beneficiary_experience', 'advisor_id', 'entity_coordinator_id', 'logo', 'entity_type_id'];

    public $translatedAttributes = ['name', 'address', 'shortname'];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = ['deleted_at'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'deleted_at',
    ];



    // public function getActivitylogOptions(): LogOptions
    // {
    //     return LogOptions::defaults()
    //         ->logOnly(['code','name:en','name:ar','sync_status'])->logOnlyDirty('name:en','name:ar');
    // }

    public function scopeFilter($query, array $filters)
    {
        if (isset($filters['search'])) {
            $query->where('code', 'LIKE', $filters['search'])->orWhere('id', $filters['search'])
                ->orWhereHas('translations', function ($subQuery) use ($filters) {
                    $subQuery->where('name', 'LIKE', "%{$filters['search']}%")
                        ->where('locale', App::getLocale());
                })
                ->orWhereHas('advisor', function ($subQuery) use ($filters) {
                    $subQuery->where('first_name', 'LIKE', "%{$filters['search']}%")
                        ->orWhere('last_name', 'LIKE', "%{$filters['search']}%")
                        ->orWhere('email', 'LIKE', "%{$filters['search']}%");
                })
                ->orWhereHas('entityCoordinator', function ($subQuery) use ($filters) {
                    $subQuery->where('first_name', 'LIKE', "%{$filters['search']}%")
                        ->orWhere('last_name', 'LIKE', "%{$filters['search']}%")
                        ->orWhere('email', 'LIKE', "%{$filters['search']}%");
                });
        }

        if (isset($filters['entity_type_id'])) {
            $query->where('entity_type_id', $filters['entity_type_id']);
        }

        return $query;
    }

    public function getLastCampaignObjectAttribute()
    {
        return $this->campaignsScores()->orderBy('campaign_entity_summary_scores.campaign_id', 'desc')->first();
    }

    public function getLastCampaignInfoAttribute(): array
    {
        $lastCampaignObject = $this->getLastCampaignObjectAttribute();
        if ($lastCampaignObject) {
            $scoreAverage = 0;
            $masterAssessorSum = $lastCampaignObject->master_assessor_answered_questions_sum;
            $masterAssessorCount = $lastCampaignObject->master_assessor_answered_questions_count;
            if ($masterAssessorSum > 0 && $masterAssessorCount) {
                $scoreAverage = $masterAssessorSum / $masterAssessorCount;
            }
            return [
                'last_campaign_date' => $lastCampaignObject->start_date,
                'last_campaign_score' => $scoreAverage
            ];
        }
        return [];
    }

    /**
     * Get the entity type that owns the entity.
     */
    public function entityType(): BelongsTo
    {
        return $this->belongsTo(EntityType::class, 'entity_type_id');
    }

    /**
     * Get the advisor that owns the entity.
     */
    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    /**
     * Get the entityCoordinator that owns the entity.
     */
    public function entityCoordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entity_coordinator_id', 'id');
    }

    /**
     * Get trainings that relates to the entity
     */
    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class);
    }

    /**
     * Get campainScore that relates to the entity
     */
    public function campaignsScores(): HasMany
    {
        return $this->hasMany(CampaignEntitySummaryScore::class);
    }

    /**
     * The campaigns that belong to the entity.
     */
    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class)->withPivot(['finished_at', 'finished_score'])->withTimestamps();
    }

    /**
     * The entity users that belong to the entity.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->where('role_id', '=', RoleEnum::ENTITY_USER)->groupBy('user_id');
    }

    /**
     * The the active campaign that belong to the entity.
     * @throws Exception
     */
    public function activeCampaign(): BelongsToMany
    {
        $campaigns = $this->campaigns()->where('status', '=', 1)->limit(1);
        if ($campaigns->count() > 0) {
            return $campaigns;
        }

        throw new RuntimeException("You don't have any assigned active campaign!", 400);
    }

    /**
     * @param $query
     * @param $translationField
     * @param $sortMethod
     * @return Builder|null
     */
    public function scopeOrderByTranslation($query, $translationField, $sortMethod = 'ASC'): ?Builder
    {
        $translationTable = $this->getTranslationsTable();
        $table = $this->getTable();


        $locale = App::getLocale();

        if (in_array($translationField, $this->translatedAttributes, true)) {
            return $query->join("{$translationTable} as t", "t.{$this->getRelationKey()}", "=", "{$table}.id")
                ->where('locale', $locale)
                ->select("{$table}.*")
                ->orderBy("t.{$translationField}", $sortMethod);
        }

        if (in_array($translationField, $this->fillable, true) || in_array($translationField, ['id', 'created_at', 'updated_at'])) {
            return $query->orderBy($translationField, $sortMethod);
        }

        return null;
    }

    public static function logColumns()
    {
        return (new self())->log_columns;
    }

    public function getTranslatedAttributes()
    {
        return $this->translatedAttributes;
    }
}
