<?php

namespace App\Repositories;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\EvidenceEntryFile;
use App\Entities\Evidencefile;
use App\Entities\User;
use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Validators\EvidenceValidator;

/**
 * Class EvidenceRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EvidencefileRepositoryEloquent extends BaseRepository implements EvidencefileRepository
{
	/**
	 * Specify Model class name
	 *
	 * @return string
	 */
	public function model()
	{
		return EvidenceEntryFile::class;
	}



	/**
	 * Boot up the repository, pushing criteria
	 */
	public function boot()
	{
		$this->pushCriteria(app(RequestCriteria::class));
	}

    public function userEvidencesCount(User $user, Campaign $campaign, Entity $entity){
	    $model = $this->model;
        $count = $model
            ->join('evidence_entries','evidence_entry_id','=','evidence_entries.id')
            ->where('evidence_entry_files.added_by','=',$user->id)
            ->where('entity_id','=',$entity->id)
            ->where('campaign_id','=',$campaign->id)->count();
        return $count;
    }

}
