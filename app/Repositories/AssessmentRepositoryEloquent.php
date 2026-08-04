<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Model;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\Assessment;


/**
 * Class AssessmentRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class AssessmentRepositoryEloquent extends BaseRepository implements AssessmentRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model(): string
    {
        return Assessment::class;
    }


    /**
     * Boot up the repository, pushing criteria
     */
    public function boot(): void
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function where(array $where): Model
    {
        $this->model = $this->model->where($where);
        return $this->model;
    }

    public function select(array $columns): Model
    {
        $this->model = $this->model->select($columns);
        return $this->model;
    }

}
