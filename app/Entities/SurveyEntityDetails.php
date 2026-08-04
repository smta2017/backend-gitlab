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
class SurveyEntityDetails extends Model implements Transformable
{
    use TransformableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ["campaign_id", "entity_id", "notes", "suggestions","created_at"];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime'
    ];




    /**
     * Get the campaign that owns this Survey.
     */
    public function campaign()
    {
        return $this->belongsTo(Campaign::class, 'campaign_id');
    }

    /**
     * Get the question that owns this Survey.
     */
    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

}
