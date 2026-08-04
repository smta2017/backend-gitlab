<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\SystemAdminRepository;
use App\Entities\SystemAdmin;
use App\Validators\SystemAdminValidator;

/**
 * Class SystemAdminRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class SystemAdminRepositoryEloquent extends BaseRepository implements SystemAdminRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return SystemAdmin::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
