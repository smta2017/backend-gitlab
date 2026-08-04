<?php

namespace App\Entities;

use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Pillar
 *
 * @property mixed $evidences
 * @package namespace App\Entities;
 */
class Pillar extends Model implements Transformable
{
    use TransformableTrait, Translatable , SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['assessment_id', 'added_by', 'code'];

    public $translatedAttributes = ['name', 'description'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'deleted_at',
    ];

    /**
     * Get the assessment that owns the pillar.
     */
    public function assessment()
    {
        return $this->belongsTo(Assessment::class);
    }

    public function sections()
    {
    	return $this->hasMany(Section::class)->orderBy('sections.id', 'ASC');
    }

	// public function evidences()
    // {
	// 	return $this->hasMany(Evidence::class);
	// }

    public function evidences()
    {
        return $this->morphMany(Evidence::class, 'evidencable');
    }
}
