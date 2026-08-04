<?php

namespace App\Factories;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Repositories\CampaignRepository;

/**
 * Class CampaignFactory.
 *
 * @package namespace App\Factories;
 */
class CampaignFactory implements CampaignFactoryInterface
{
    public function __construct(CampaignRepository $campaigns)
    {
        $this->campaigns = $campaigns;
    }

    public function create(array $attributes = []) : Campaign
    {
        $campaign = $this->campaigns->create( $attributes );
        return $campaign;
    }

    public function changeAssessmentType(Campaign $campaign, int $entity_id, int $assessment_type){
        return $campaign->entities()->updateExistingPivot($entity_id, ['assessment_type' => $assessment_type]);
    }

    public function saveInductionDetails(Campaign $campaign, int $entity_id, array $details){
        return $campaign->entities()->updateExistingPivot($entity_id, $details);
    }

    public function saveSkipAdvisor(Campaign $campaign, int $entity_id, string $reason)
    {
        return $campaign->entities()->updateExistingPivot($entity_id, ['skip_status' => 1, 'skip_reason' => $reason]);
    }
}
