<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class Pillar.
 *
 * @package namespace App\Entities;
 */
class SubmittedCampaigns extends Model implements Transformable
{
	use TransformableTrait;

	protected $table = "submittedcampaigns";

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['campaign_id', 'user_id','entity_id','type','skip_status','skip_reason'];


	// const FINAL_STAGE = 6;
	const FINAL_STAGE = 10;
	const FINAL_STAGE_OLD = 4;

	/**
	 * Get the assessment that owns the pillar.
	 */
	public function campaign()
	{
		return $this->belongsTo(Campaign::class);
	}

	public function creator(){
		return $this->belongsTo(User::class, 'user_id');
	}

	public function entity(){
		return $this->belongsTo(Entity::class);
	}
}
