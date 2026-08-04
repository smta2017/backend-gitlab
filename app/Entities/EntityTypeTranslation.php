<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class EntityTypeTranslation.
 *
 * @package namespace App\Entities;
 */
class EntityTypeTranslation extends Model implements Transformable
{
    use TransformableTrait;

    public $table = 'entity_type_translations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
    ];

    public $timestamps = false;
}
