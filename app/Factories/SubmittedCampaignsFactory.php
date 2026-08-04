<?php

namespace App\Factories;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\SubmittedCampaigns;
use App\Helpers\DataHelper;
use App\Repositories\SubmittedCampaignsRepository;
use Illuminate\Support\Facades\Auth;

/**
 * Class SubmittedCampaignsFactory.
 *
 * @package namespace App\Factories;
 */
class SubmittedCampaignsFactory implements SubmittedCampaignsFactoryInterface
{
	public $submittedCampaigns;

	public function __construct(SubmittedCampaignsRepository $submittedCampaigns)
	{
		$this->submittedCampaigns = $submittedCampaigns;
	}

	public function create(array $attributes = []): SubmittedCampaigns
	{
		$allowedKeys = [
			'campaign_id',
			'user_id',
			'entity_id',
			'type'
		];
		$args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
		if ($args['type'] != 2 && $args['type'] != 5) {
			return $this->submittedCampaigns->updateOrCreate(['campaign_id' => $args['campaign_id'], 'entity_id' => $args['entity_id'], 'type' => $args['type']], $args);
		} else {
			return $this->submittedCampaigns->updateOrCreate(
				['campaign_id' => $args['campaign_id'], 'entity_id' => $args['entity_id'], 'type' => $args['type'], 'user_id' => $args['user_id']],
				$args
			);
		}
	}

	public function skipStage(Campaign $campaign, int $entity_id, string $reason, $stage)
	{

		$entity_coordinator = Entity::find($entity_id)->entity_coordinator_id;

		$args = [
			'campaign_id' => $campaign->id,
			'user_id' => $entity_coordinator,
			'entity_id' => $entity_id,
			'type' => $stage,
			'skip_status' => 1,
			'skip_reason' => $reason
		];
		$this->submittedCampaigns->create($args);
	}
}
