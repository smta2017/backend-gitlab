<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class Evidencefile.
 *
 * @package namespace App\Entities;
 */
class Evidencefile extends Model implements Transformable
{
	use TransformableTrait;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['file_uploaded', 'evidence_id'];

	/**
	 * The attributes that should be hidden for arrays.
	 *
	 * @var array
	 */
	protected $hidden = [];

	/**
	 * Get the evidence that owns the evidencefile.
	 */
	public function evidence()
	{
		return $this->belongsTo(Evidence::class);
	}
}
