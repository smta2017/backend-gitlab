<?php

namespace App\Repositories;

use App\Entities\SubmittedCampaigns;
use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;


/**
 * Class SubmittedCampaignsRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class SubmittedCampaignsRepositoryEloquent extends BaseRepository implements SubmittedCampaignsRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return SubmittedCampaigns::class;
	}

	/**
	 * Boot up the repository, pushing criteria
	 */
	public function boot()
	{
		$this->pushCriteria(app(RequestCriteria::class));
	}

}
