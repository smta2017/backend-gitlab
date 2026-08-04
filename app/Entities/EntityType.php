<?php

namespace App\Entities;

use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class EntityType.
 *
 * @package namespace App\Entities;
 */
class EntityType extends Model implements Transformable
{
    use TransformableTrait, Translatable, SoftDeletes;

    public $table = 'entity_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'code',
    ];

    public $translatedAttributes = ['name'];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'deleted_at',
    ];

    public function entities()
    {
        return $this->hasMany(Entity::class, 'entity_type_id');
    }
}
