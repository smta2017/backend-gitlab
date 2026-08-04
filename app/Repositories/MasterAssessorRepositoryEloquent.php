<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\MasterAssessorRepository;
use App\Entities\MasterAssessor;
use App\Validators\MasterAssessorValidator;

/**
 * Class MasterAssessorRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class MasterAssessorRepositoryEloquent extends BaseRepository implements MasterAssessorRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return MasterAssessor::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
