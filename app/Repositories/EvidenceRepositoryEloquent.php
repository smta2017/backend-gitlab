<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\Evidence;
use App\Validators\EvidenceValidator;

/**
 * Class EvidenceRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EvidenceRepositoryEloquent extends BaseRepository implements EvidenceRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Evidence::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
