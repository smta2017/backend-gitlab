<?php

namespace App\Repositories;

use App\Enums\Role;
use Illuminate\Support\Facades\DB;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\PillarRepository;
use App\Entities\Pillar;

/**
 * Class EntityRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class PillarRepositoryEloquent extends BaseRepository implements PillarRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return Pillar::class;
	}

	/**
	 * Boot up the repository, pushing criteria
	 */
	public function boot()
	{
		$this->pushCriteria(app(RequestCriteria::class));
	}

	public function notAvailablePillars($campaign,$entity_id){
		return DB::table('pillars')->select('pillars.id')
		->join('campaign_user','pillars.id', '=', 'campaign_user.pillar_id', 'inner')
		->join('users','user_id','=','users.id', 'inner')
		->where('campaign_id','=',$campaign->id)
		->where('entity_id','=',$entity_id)
		->where('role_id','=',Role::ENTITY_USER)
		->get();
	}

}
