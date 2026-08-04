<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\PillarTranslationRepository;
use App\Entities\PillarTranslation;

/**
 * Class PillarTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class PillarTranslationRepositoryEloquent extends BaseRepository implements PillarTranslationRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return PillarTranslation::class;
	}



	/**
	 * Boot up the repository, pushing criteria
	 */
	public function boot()
	{
		$this->pushCriteria(app(RequestCriteria::class));
	}

}
