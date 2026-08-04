<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
/**
 * Class Training.
 *
 * @package namespace App\Entities;
 */
class Training extends Model implements Transformable
{
    use TransformableTrait , SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['year', 'type','section', 'number_of_attendees', 'number_of_hours', 'entity_id'];

    protected $hidden = [
        'deleted_at',
    ];


    protected $casts = [
        'deleted_at' => 'datetime'
    ];
    /**
     * Get Entity that owns the training
     */
    public function entity()
    {
        return $this->belongsTo(Entity::class);
    }

}
