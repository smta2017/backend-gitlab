<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\comment_sectionRepository;
use App\Entities\CommentSection;
use App\Validators\CommentSectionValidator;

/**
 * Class CommentSectionRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class CommentSectionRepositoryEloquent extends BaseRepository implements CommentSectionRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return CommentSection::class;
    }

    

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
