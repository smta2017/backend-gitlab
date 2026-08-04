<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Class EntityTranslation.
 *
 * @package namespace App\Entities;
 */
class EntityTranslation extends Model implements Transformable
{
    use TransformableTrait;

    public $table = 'entity_translations';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['id','name', 'address', 'shortname'];

    public $timestamps = false;

}
