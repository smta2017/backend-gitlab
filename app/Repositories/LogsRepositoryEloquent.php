<?php

namespace App\Repositories;

// use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\LogsRepository;
use App\Entities\Logs;
use App\Validators\LogsValidator;
use App\Repositories\BaseRepository;

/**
 * Class LogsRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class LogsRepositoryEloquent extends BaseRepository implements LogsRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Logs::class;
    }
    protected $fieldSearchable = [
    
        'actor_name'
    ];
    /**
    * Specify Validator class name
    *
    * @return mixed
    */
    public function validator()
    {

        return LogsValidator::class;
    }


    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
