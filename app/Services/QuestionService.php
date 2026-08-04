<?php

namespace App\Services;

use App\Entities\Assessment;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\Question;
use App\Factories\QuestionFactory;
use App\Repositories\QuestionRepository;
use Illuminate\Support\Facades\DB;

class QuestionService
{
	public function __construct(
		QuestionRepository $questions,
		QuestionFactory $questionFactory
	)
	{
		$this->questions = $questions;
		$this->questionFactory = $questionFactory;
	}

	/**
	 * Get list of all questions
	 * @param  array  $params Extra options or filters params
	 * @return \Illuminate\Database\Eloquent\Collection   Collection of ratings
	 */
	public function all(array $params)
	{

	}

	public function create(array $attributes)
	{

	}

	public function edit(array $attributes, int $questionId)
	{

	}

	public function paginate(array $params){
		return $this->questions->select(['*'])->where($params['where'])->paginate($params['limit'],$params['columns']);
	}

	public function findOneByID($id){
		if(!empty($id)){
			try{
				return $this->questions->find($id);
			}catch(\Exception $e){
				throw new \Exception("Question is not found!");
			}
		}
	}

	public function allQuestions(Assessment $assessment){
		DB::enableQueryLog();
		dd(DB::table('questions')
		         ->join('sections','questions.section_id','=','sections.id')
		         ->join('pillars','sections.pillar_id','=','pillars.id')
		         ->join('assessments','pillars.assessment_id','=','assessments.id')
				->where('assessments.id','=',$assessment->id)->toSql());
	}

	public function getUserProgress(int $user_id, int $campaign_id, int $entity_id){
		return $this->questions->getUserProgress($user_id, $campaign_id, $entity_id);
	}
}