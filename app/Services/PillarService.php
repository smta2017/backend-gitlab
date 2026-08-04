<?php

namespace App\Services;

use App\Entities\Pillar;
use App\Factories\PillarFactory;
use App\Repositories\PillarRepository;

class PillarService
{
	public function __construct(
		PillarRepository $pillars,
		PillarFactory $pillarFactory
	)
	{
		$this->pillars = $pillars;
		$this->pillarFactory = $pillarFactory;
	}

	/**
	 * Get list of all pillars
	 * @param  array  $params Extra options or filters params
	 * @return \Illuminate\Database\Eloquent\Collection   Collection of pillars
	 */
	public function all(array $params)
	{
		
    }

	public function create(array $attributes)
	{

	}

	public function edit(array $attributes, int $sectionId)
	{

	}

	public function paginate(array $params){
		return $this->pillars->select(['*'])->where($params['where'])->paginate($params['limit'],$params['columns']);
	}

	public function findOneByID($id){
		if(!empty($id)){
			try{
				return $this->pillars->find($id);
			}catch(\Exception $e){
				throw new \Exception("Pillar is not found!");
			}
		}
	}

	public function getPillarSections(Pillar $pillar){
		if($sections = $pillar->sections){
			return $sections;
		}else{
			throw new \Exception("No sections assigned to this pillar (".$pillar->name.")!");
		}
	}

	public function notAvailablePillars($campaign, $entity_id){
		$return = [];
		$IDs = $this->pillars->notAvailablePillars($campaign, $entity_id);
		if(!$IDs->isEmpty()){
			foreach ($IDs as $pillar){
				$return[] = $pillar->id;
			}
		}

		return $return;
	}
	public function getPillarLogo(Pillar $pillar){
        $logo = $pillar->logo;
        if(empty($logo)){
            $logo = strtoupper($pillar->id);
        }
        return $logo;
    }
}