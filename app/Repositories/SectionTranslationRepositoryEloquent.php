<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\SectionTranslationRepository;
use App\Entities\SectionTranslation;

/**
 * Class SectionTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class SectionTranslationRepositoryEloquent extends BaseRepository implements SectionTranslationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return SectionTranslation::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
