<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class Evidence
 *
 * @package namespace App\Entities;
 */
class Evidence extends Model implements Transformable
{
	use TransformableTrait, \Astrotomic\Translatable\Translatable , SoftDeletes;

    public $table = "evidences";

	/**
	 * The attributes that are mass assignable. test
	 *
	 * @var array
	 */
	protected $fillable = ['evidencable_id','evidencable_type'];

    public $translatedAttributes = ['name', 'description'];

	/**
	 * The attributes that should be hidden for arrays.
	 *
	 * @var array
	 */
	protected $hidden = [
		'deleted_at',
	];

	public function evidencable()
    {
        return $this->morphTo();
    }


	/**
	 * Get the pillar that owns the evidence.
	 */
	public function pillar()
	{
		return $this->belongsTo(Pillar::class);
	}

	/**
	 * Get Evidence related entires
	 */
	public function evidenceEntries()
	{
		return $this->hasMany(EvidenceEntry::class);

	}

}
