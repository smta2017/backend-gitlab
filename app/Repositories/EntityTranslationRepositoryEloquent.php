<?php

namespace App\Repositories;

use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\EntityTranslationRepository;
use App\Entities\EntityTranslation;
use App\Validators\EntityTranslationValidator;
use App;

/**
 * Class EntityTranslationRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EntityTranslationRepositoryEloquent extends BaseRepository implements EntityTranslationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return EntityTranslation::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function checkEntityNameExists(string $name, string $locale = '', array $except = array()){
    	$model = $this->model;
    	if(empty($locale)){
    		$locale = App::getLocale();
	    }
	    $model = $model->where('name','=',$name)->where('locale','=',$locale);
    	if(!empty($except)){
		    $model = $model->whereNotIn('entity_id',$except);
	    }

	    return $model;
    }
    
}