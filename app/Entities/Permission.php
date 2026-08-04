<?php

namespace App\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Entities\Role;

/**
 * Class Question.
 *
 * @package namespace App\Entities;
 */
class Permission extends Model 
{
	use SoftDeletes;

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array
	 */
	protected $fillable = ['permission'];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }

}
