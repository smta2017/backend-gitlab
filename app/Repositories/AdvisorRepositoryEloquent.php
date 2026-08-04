<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\AdvisorRepository;
use App\Entities\Advisor;
use App\Validators\AdvisorValidator;

/**
 * Class AdvisorRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class AdvisorRepositoryEloquent extends BaseRepository implements AdvisorRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Advisor::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
