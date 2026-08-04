<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\SurveyEntityAnswer;

/**
 * Class SurveyEntityAnswerRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class SurveyEntityAnswerRepositoryEloquent extends BaseRepository implements SurveyEntityAnswerRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return SurveyEntityAnswer::class;
	}

	/**
	 * Boot up the repository, pushing criteria
	 */
	public function boot()
	{
		$this->pushCriteria(app(RequestCriteria::class));
	}

	public function where($field,$operator,$value){
		$this->model = $this->model->where($field,$operator,$value);
		return $this->model;
	}

	public function select(array $columns){
		$this->model = $this->model->select($columns);
		return $this->model;
	}

    public function getSurveyEntityAnswers(int $survey_entity_details_id){
        return DB::table('survey_entity_answers')
            ->select(['question_id','answer'])
            ->where('survey_entity_answers.survey_entity_details_id', '=', $survey_entity_details_id);
    }

}
