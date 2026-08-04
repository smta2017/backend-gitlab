<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class SurveyEntityDetails.
 *
 * @package namespace App\Entities;
 */
class SurveyEntityAnswer extends Model implements Transformable
{
    use TransformableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ["survey_entity_details_id", "question_id", "answer"];


    /**
     * Get the SurveyEntityDetails that owns this Answer.
     */
    public function SurveyEntityDetails()
    {
        return $this->belongsTo(SurveyEntityDetails::class, 'survey_entity_details_id');
    }


}
