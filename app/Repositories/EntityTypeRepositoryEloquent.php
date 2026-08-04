<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\EntityTypeRepository;
use App\Entities\EntityType;

/**
 * Class EntityTypeRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EntityTypeRepositoryEloquent extends BaseRepository implements EntityTypeRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return EntityType::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
}
