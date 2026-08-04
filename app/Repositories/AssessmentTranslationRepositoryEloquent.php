<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\AssessmentTranslationRepository;
use App\Entities\AssessmentTranslation;
use App\Validators\AssessmentTranslationValidator;

/**
 * Class AssessmentTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class AssessmentTranslationRepositoryEloquent extends BaseRepository implements AssessmentTranslationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return AssessmentTranslation::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
