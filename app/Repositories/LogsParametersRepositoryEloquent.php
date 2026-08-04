<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\LogsParametersRepository;
use App\Entities\LogsParameters;
use App\Validators\LogsParametersValidator;

/**
 * Class LogsParametersRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class LogsParametersRepositoryEloquent extends BaseRepository implements LogsParametersRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return LogsParameters::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
