<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\BaseRepository;
use App\Entities\Entity;
use App\Validators\EntityValidator;

/**
 * Class EntityRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EntityRepositoryEloquent extends BaseRepository implements EntityRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Entity::class;
    }

    public function getAvailableEntitiesIDs(int $campaign_id, $start_date)
    {
        $return = DB::table('entities')
            ->select(['entity_id'])
            ->join('campaign_entity', 'entity_id', '=', 'entities.id', 'inner')
            ->join('campaigns', 'campaign_id', '=', 'campaigns.id', 'left')
            //->where('end_date','>=', $start_date)
            ->whereRaw("(end_date >= '$start_date' and campaigns.status <> 3) ")
            //->orWhere('campaign_entity.campaign_id','=',$campaign_id)
            ->whereNotIn('campaigns.status', ['2', '0'])
            ->whereRaw('campaigns.deleted_at IS NULL')
            ->groupBy('entity_id');

        return $return;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function assignAdvisorToEntities(int $userId, array $entities)
    {


        $this->model->whereAdvisorId($userId)->update(['advisor_id' => null]);
        $this->model->whereIn('id', $entities)->whereRaw('advisor_id IS NULL')->update(['advisor_id' => $userId]);
    }

    public function deassignAdvisorFromEntities(int $entity_id)
    {
        $this->model->where('id', $entity_id)->update(['advisor_id' => NULL]);
    }

    public function deAssignAdvisorFromAllEntities(int $advisor_id)
    {
        $this->model->where('advisor_id', $advisor_id)->update(['advisor_id' => NULL]);
    }

    public function assignEntityCoordinator(int $userId, int $entityId)
    {
        $this->model->where('id', $entityId)->update(['entity_coordinator_id' => $userId]);
    }


    public function findWhereNotInIDs($IDs)
    {
        $this->model = $this->model->whereNotIn('entities.id', $IDs);
        return $this->model;
    }

    public function withTrashed()
    {
        $this->model = $this->model->withTrashed();
        return $this;
    }
}
