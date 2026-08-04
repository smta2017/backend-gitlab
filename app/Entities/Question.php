<?php

namespace App\Entities;

use App\Enums\RatingType;
use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;

/**
 * Class Question
 *
 * @package namespace App\Entities;
 */
class Question extends Model implements Transformable, TranslatableContract
{
    use TransformableTrait, Translatable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['weight', 'code', "section_id"];

    public $translatedAttributes = ['title', 'question_text', 'description', 'current2', 'current3', 'current4', 'current5', 'future3', 'future4', 'future5', 'future6'];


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
     * Get the assessment that owns this pillar.
     */
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function assessorRating($campaign_id, $entity_id)
    {
        return $this->hasMany(Rating::class)
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('rate_type', '=', RatingType::ASSESSOR);
    }

    public function typeRating($campaign_id, $entity_id, int $type)
    {
        return $this->hasMany(Rating::class)
            ->where('campaign_id', '=', $campaign_id)
            ->where('entity_id', '=', $entity_id)
            ->where('rate_type', '=', $type);
    }

  public function evidences()
    {
        return $this->morphMany(Evidence::class, 'evidencable');
    }
}
