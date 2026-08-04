<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\EntityCoordinatorRepository;
use App\Entities\EntityCoordinator;
use App\Validators\EntityCoordinatorValidator;

/**
 * Class EntityCoordinatorRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EntityCoordinatorRepositoryEloquent extends BaseRepository implements EntityCoordinatorRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return EntityCoordinator::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
