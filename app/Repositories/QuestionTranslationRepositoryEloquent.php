<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\QuestionTranslationRepository;
use App\Entities\QuestionTranslation;
use App\Validators\QuestionTranslationValidator;

/**
 * Class QuestionTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class QuestionTranslationRepositoryEloquent extends BaseRepository implements QuestionTranslationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return QuestionTranslation::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
