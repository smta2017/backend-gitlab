<?php

namespace App\Entities;

use App\Service;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\App;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class Assessment.
 *
 * @property HasMany $pillars
 * @package namespace App\Entities;
 */
class Assessment extends Model implements Transformable
{
    use TransformableTrait, Translatable, SoftDeletes;

    const  DEEPDIVE_TYPE  = 1;
    const  SELF_TYPE  = 2;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['added_by', 'assessment_type', 'assessment_year'];

    public array $translatedAttributes = ['name'];

    protected $appends = ['incampaign'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'deleted_at',
    ];

    public $user_id, $campaign_id, $entity_id;

    public function getInCampaignAttribute(): bool
    {
        return $this->campaigns->count() > 0;
    }

    public function getQuestionsCountAttribute(): array
    {
        $assessmentId = $this->id;
        $return = $this->join('pillars', 'assessments.id', '=', 'pillars.assessment_id')
            ->join('sections', 'pillars.id', '=', 'sections.pillar_id')
            ->join('questions', 'sections.id', '=', 'questions.section_id')
            ->where('assessment_id', $assessmentId)
            ->whereRaw('questions.deleted_at IS NULL')
            ->whereRaw('sections.deleted_at IS NULL')
            ->whereRaw('pillars.deleted_at IS NULL');

        $data['fullCount'] = $return->count();

        if (!empty($this->user_id) && !empty($this->campaign_id) && !empty($this->entity_id)) {
            $campaign_id = $this->campaign_id;
            $entity_id = $this->entity_id;
            $user_id = $this->user_id;
            $return = $return->join('campaign_user', function ($join) use ($campaign_id, $entity_id, $user_id) {
                $join->on('pillars.id', '=', 'campaign_user.pillar_id');
                $join->where('campaign_id', '=', $campaign_id);
                $join->where('entity_id', '=', $entity_id);
                $join->where('user_id', '=', $user_id);
            });
        }

        $data['myCount'] = count($return->groupBy('questions.id')->get());

        return $data;
    }

    /**
     * Get the campaigns for the assessment.
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class)->where('status', '!=', '2');
    }

    /**
     * Get the pillars for the assessment.
     */
    public function pillars($IDnotIn = []): HasMany
    {
        $pillars = $this->hasMany(Pillar::class);
        if (!empty($IDnotIn)) {
            $pillars = $pillars->whereNotIn('ID', $IDnotIn);
        }
        $pillars->orderBy('pillars.id', 'ASC');
        return $pillars;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, "added_by", "id");
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'assessment_services')
            ->withTimestamps();
    }

    public function scopeOrderByTranslation($query, $translationField, $sortMethod = 'ASC')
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
    }

    public function getTranslatedAttributes()
    {
        return $this->translatedAttributes;
    }

}
