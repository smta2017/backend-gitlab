<?php

namespace App\Repositories;

use App\Repositories\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\TrainingRepository;
use App\Entities\Training;
use App\Validators\TrainingValidator;

/**
 * Class TrainingRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class TrainingRepositoryEloquent extends BaseRepository implements TrainingRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    
    public function model()
    {
        return Training::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
