<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\SurveyEntityDetails;

/**
 * Class SurveyEntityDetailsRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class SurveyEntityDetailsRepositoryEloquent extends BaseRepository implements SurveyEntityDetailsRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return SurveyEntityDetails::class;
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

	public function getCampaignEntitySurveyDetails(int $campaignID,int $entityID){
        return $this->model->where('survey_entity_details.campaign_id','=',$campaignID)
            ->where('survey_entity_details.entity_id','=',$entityID);
	}

    public function getAllCampaignEntitySurveyDetails($year)
    {
        return $this->model->whereYear('survey_entity_details.created_at',$year);
    }

}
