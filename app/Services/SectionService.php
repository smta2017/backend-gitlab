<?php

namespace App\Services;

use App\Entities\Section;
use App\Factories\SectionFactory;
use App\Repositories\SectionRepository;

class SectionService
{
	public function __construct(
		SectionRepository $sections,
		SectionFactory $sectionFactory
	)
	{
		$this->sections = $sections;
		$this->sectionFactory = $sectionFactory;
	}

	/**
	 * Get list of all sections
	 * @param  array  $params Extra options or filters params
	 * @return \Illuminate\Database\Eloquent\Collection   Collection of sections
	 */
	public function all(array $params)
	{

	}

	public function create(array $attributes)
	{

	}

	public function edit(array $attributes, int $assessmentId)
	{

	}

	public function paginate(array $params){
		return $this->sections->select(['*'])->where($params['where'])->paginate($params['limit'],$params['columns']);
	}

	public function findOneByID($id){
		if(!empty($id)){
			try{
				return $this->sections->find($id);
			}catch(\Exception $e){
				throw new \Exception("Section is not found!".$e->getMessage());
			}
		}
	}

	public function getSectionQuestions(Section $section){
		if($questions = $section->questions){
			return $questions;
		}else{
			throw new \Exception("No questions assigned to this section (".$section->name.")!");
		}
	}
}