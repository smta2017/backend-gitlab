<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Contracts\Transformable;
use Prettus\Repository\Traits\TransformableTrait;

/**
 * Class EntityUser.
 *
 * @package namespace App\Entities;
 */
class EntityUser extends Model implements Transformable
{
	use TransformableTrait;

	protected $table = "entity_user";

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['user_id', 'entity_id'];

	/**
	 * Get the user that owns the pillar.
	 */
	public function User()
	{
		return $this->belongsTo(User::class);
	}

	public function entity(){
		return $this->belongsTo(Entity::class);
	}
}
