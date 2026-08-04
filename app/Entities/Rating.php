<?php

namespace App\Entities;

use App\CriteriaRate;
use App\RateStrengthPoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Astrotomic\Translatable\Translatable;

/**
 * Class Rating.
 *
 * @package namespace App\Entities;
 */
class Rating extends Model implements Transformable
{
    use TransformableTrait, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'question_id',
        'campaign_id',
        'entity_id',
        'score',
        'rate_type',
        'assessor_comment',
        'assessor_comment2',
        'quality_comment',
        'quality_approval',
        'master_assessor_comment',
        'master_assessor_approval',
        'visit_questions',
        'most_views',
        'added_by',
        'submitted_at'
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'deleted_at' => 'datetime'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'deleted_at',
    ];

    /**
     * Get the question that owns this rating.
     */
    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    /**
     * Get the campaign that owns this rating.
     */
    public function campaign()
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * Get the question that owns this rating.
     */
    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function answers()
    {
        return $this->hasMany(CriteriaRate::class, 'rating_id', 'id');
    }

    public function CriteriaRates()
    {
        return $this->hasMany(CriteriaRate::class, 'rating_id', 'id');
    }

    public function strengthPoints()
    {
        return $this->hasMany(RateStrengthPoint::class, 'rating_id', 'id');
    }

    public function comments()
    {
        return $this->hasMany(RatingComment::class, 'rating_id', 'id');
    }
}
