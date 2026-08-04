<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class CampaignTranslation.
 *
 * @package namespace App\Entities;
 */
class CampaignTranslation extends Model implements Transformable
{
    use TransformableTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['name'];

	public $timestamps = false;

	public function campaign(){
		return $this->belongsTo(Campaign::class)->where('campaigns.status','!=','2');
	}
}
