<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\CampaignTranslationRepository;
use App\Entities\CampaignTranslation;
use App\Validators\CampaignTranslationValidator;

/**
 * Class CampaignTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class CampaignTranslationRepositoryEloquent extends BaseRepository implements CampaignTranslationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return CampaignTranslation::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

	public function checkCampaignNameExists(string $name, string $locale = '', array $except = array()){
		$model = $this->model->has('campaign');
		if(empty($locale)){
			$locale = App::getLocale();
		}
		$model = $model->where('name','=',$name)->where('locale','=',$locale);
		if(!empty($except)){
			$model = $model->whereNotIn('campaign_id',$except);
		}

		return $model;
	}
    
}
