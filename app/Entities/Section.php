<?php

namespace App\Entities;

use App\Enums\RatingType;
use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;


/**
 * Class Section.
 *
 * @package namespace App\Entities;
 */
class Section extends Model implements Transformable ,TranslatableContract
{
	use TransformableTrait, Translatable, SoftDeletes;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ["pillar_id", "code"];

	public $translatedAttributes = ['name', 'description'];

	/**
	 * The attributes that should be mutated to dates.
	 *
	 * @var array
	 */
    protected $casts = [
        'deleted_at' => 'datetime'
    ];

	/**
	 * The attributes that should be hidden for arrays.
	 *
	 * @var array
	 */
	protected $hidden = [
		'deleted_at',
	];

	/**
	 * Get the assessment that owns this pillar.
	 */
	public function pillar()
	{
		return $this->belongsTo(Pillar::class, 'pillar_id');
	}

	public function questions(){
		return $this->hasMany(Question::class);
	}

	public function comments(int $campaign_id, int $entity_id, int $rate_type = RatingType::ASSESSOR){
		return $this->hasMany(CommentSection::class)
			->where('campaign_id', '=', $campaign_id)
			->where('entity_id', '=', $entity_id)
            ->where("rate_type", '=', $rate_type);
	}

}
