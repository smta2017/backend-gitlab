<?php

namespace App\Repositories;

use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\BaseRepository;
use App\Entities\Assessor;
use App\Validators\AssessorValidator;

/**
 * Class AssessorRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class AssessorRepositoryEloquent extends BaseRepository implements AssessorRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Assessor::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
