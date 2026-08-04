<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\Rating;
use Illuminate\Database\Eloquent\Scope;

use function PHPUnit\Framework\isNull;

/**
 * Class RatingRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class RatingRepositoryEloquent extends BaseRepository implements RatingRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return Rating::class;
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

	public function getCampaignEntityRatings(int $campaignID,int $entityID, array $type = [], int $user_id = 0){
	    $data = $this->model;
		$data = $data->where('ratings.campaign_id','=',$campaignID)
			->where('ratings.entity_id','=',$entityID);
        if(!empty($type)){
            $data = $data->whereIn('rate_type', $type);
        }
        $data = $data->join('questions', 'ratings.question_id','=', 'questions.id')
            ->join('sections', 'questions.section_id','=', 'sections.id')
            ->join('pillars', 'sections.pillar_id','=', 'pillars.id')
            ->whereRaw('questions.deleted_at IS NULL')
            ->whereRaw('sections.deleted_at IS NULL')
            ->whereRaw('pillars.deleted_at IS NULL')
            ->whereRaw('ratings.score != 0');
        if(!empty($user_id)){
            $data = $data->join('campaign_user', function($join) use ($campaignID, $entityID) {
                    $join->on('sections.pillar_id', '=', 'campaign_user.pillar_id');
                    $join->where('campaign_user.campaign_id', '=', $campaignID);
                    $join->where('campaign_user.entity_id', '=', $entityID);
                })->where('campaign_user.user_id', '=', $user_id);
        }
        //$data = $data->groupBy('ratings.id');
		return $data;
	}
	public function getCampaignEntityRatingsNew(int $campaignID,int $entityID, $type = null, int $user_id = 0){
	    $data = $this->model;
		$data = $data->where('ratings.campaign_id','=',$campaignID)
			->where('ratings.entity_id','=',$entityID);
        if(!is_null($type)){
			if($type == 1){
				$data = $data->where('rate_type', $type);
			}elseif($type == 5 || $type == 8 || $type == 9){
				$data = $data->where('rate_type', $type)->where('score','!=',-1);
			}else{
				$data = $data->where('rate_type', $type)->where('score','!=',0);
			}
        }
        $data = $data->join('questions', 'ratings.question_id','=', 'questions.id')
            ->join('sections', 'questions.section_id','=', 'sections.id')
            ->join('pillars', 'sections.pillar_id','=', 'pillars.id')
            ->whereRaw('questions.deleted_at IS NULL')
            ->whereRaw('sections.deleted_at IS NULL')
            ->whereRaw('pillars.deleted_at IS NULL')
            ->whereRaw('ratings.score != 0');
			$ss = $data->toRawSql();
			$ss2 = $data->count();
        if(!empty($user_id)){
            $data = $data->join('campaign_user', function($join) use ($campaignID, $entityID) {
                    $join->on('sections.pillar_id', '=', 'campaign_user.pillar_id');
                    $join->where('campaign_user.campaign_id', '=', $campaignID);
                    $join->where('campaign_user.entity_id', '=', $entityID);
                })->where('campaign_user.user_id', '=', $user_id);
        }
        //$data = $data->groupBy('ratings.id');
		return $data;
	}



}