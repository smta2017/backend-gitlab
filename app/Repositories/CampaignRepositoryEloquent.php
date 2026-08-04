<?php

namespace App\Repositories;

use App\Entities\Entity;
use App\Enums\RatingType;
use Illuminate\Support\Facades\DB;
use App\Repositories\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\CampaignRepository;
use App\Entities\Campaign;
use App\Validators\CampaignValidator;

/**
 * Class CampaignRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class CampaignRepositoryEloquent extends BaseRepository implements CampaignRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Campaign::class;
    }

    public function checkDatesCollisions($start_date, $end_date, $entity_id, $campaign_id)
    {
        return DB::table('campaigns')
            ->join('campaign_entity', 'campaigns.id', '=', 'campaign_entity.campaign_id', 'inner')
            ->where('campaign_entity.entity_id', '=', $entity_id)
            //->where('end_date','>=',$start_date)
            ->whereRaw("(end_date >= '$start_date' and campaigns.status <> 3) ")
            ->where('campaign_entity.campaign_id', '!=', $campaign_id)
            ->whereNotIn('campaigns.status', ['2', '0'])
            ->whereRaw('campaigns.deleted_at IS NULL')
            ->count();
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function getSubmittedEntitiesInCampaign($campaign, $entity)
    {
        return $campaign->submittedEntitiesInCampaign()->where(['entity_id' => $entity->id, 'type' => 1])->get();
    }

    public function getSubmittedEntitiesInCampaignBeforeDate($campaign, $entity, $date)
    {
        return $campaign->submittedEntitiesInCampaign()->where(['entity_id' => $entity->id, 'type' => 1])->wherePivot('created_at', '>', $date)->get();
    }

    public function getNotDraft()
    {
        $this->model = $this->model->where('status', '!=', '2');
        return $this;
    }

    public function getAssessmentSubmissionDate(Campaign $campaign, Entity $entity, $type = RatingType::SELF)
    {
        $submitted = $campaign->submittedEntitiesInCampaign()
            ->where('entity_id', '=', $entity->id)
            ->where('type', '=', $type)->get();
        if ($submitted->count()) {
            return $submitted->first()->pivot->created_at;
        } else {
            return false;
        }
    }

    public function getSelfAssessmentSubmissionDate(Campaign $campaign, Entity $entity)
    {
        return $this->getAssessmentSubmissionDate($campaign, $entity, RatingType::SELF);
    }

    public function getMaturityAssessmentSubmissionDate(Campaign $campaign, Entity $entity)
    {
        return $this->getAssessmentSubmissionDate($campaign, $entity, RatingType::MATURITY);
    }

    public function getAllSubmittedEntitiesInCampaign(Campaign $campaign)
    {
        return $campaign->submittedEntitiesInCampaign()->groupBy("entity_id")->get();
    }

    public function isEntitySubmittedCampaignByType(Campaign $campaign, Entity $entity, int $type)
    {
        return $campaign->submittedEntitiesInCampaign()->where(['entity_id' => $entity->id, 'type' => $type])->count() > 0;
    }

    public function isEntitySubmittedSelf(Campaign $campaign, Entity $entity)
    {
        return $this->isEntitySubmittedCampaignByType($campaign, $entity, RatingType::SELF);
    }

    public function isEntitySubmittedMaturity(Campaign $campaign, Entity $entity)
    {
        return $this->isEntitySubmittedCampaignByType($campaign, $entity, RatingType::MATURITY_OLD);
    }
    public function isEntitySubmittedMaturityNew(Campaign $campaign, Entity $entity)
    {
        return $this->isEntitySubmittedCampaignByType($campaign, $entity, RatingType::MATURITY);
    }

    public function getCampaignYears()
    {
        $years = [];

        $items = DB::table('campaigns')->where('status', '!=', 2)->get();
        $years = $items->unique(function ($item) {
            return date("Y", strtotime($item->created_at));
        })->map(function ($item) {
            return date("Y", strtotime($item->created_at));
        })->sort()->toArray();

        return array_values($years);
    }

    public function withTrashed()
    {
        $this->model = $this->model->withTrashed();
        return $this;
    }
}
