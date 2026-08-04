<?php

namespace Database\Seeders;

use App\CampaignEntity;
use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use App\Enums\Role;
use App\Http\Controllers\API\V1\CampaignController;
use App\Services\CampaignService;
use Dotenv\Parser\Entry;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UpdateAssessmentPercentage extends Seeder
{

    public function __construct(
        private readonly CampaignService $campaignService
    ) {}
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $masters = User::whereRoleId(Role::MASTER_ASSESSOR)->first();

        $campaigns = Campaign::whereIn('status', [0, 3])->get();
        
        foreach ($campaigns as $campaign) {

            $currentUser = \Auth::loginUsingId($masters->id);
            $campaign = $this->campaignService->getCampaignWithEntitiesProgress($campaign->id, $currentUser);

            $progress = $campaign->entities_progress;

            if (count($progress) > 0) {

                foreach ($progress as $entity) {
                    CampaignEntity::whereEntityId($entity['entity_id'])->whereCampaignId($campaign->id)->update(
                        [
                            'self_assessment_progress_percentage' => $entity['self_assessment_progress_percentage']
                        ]
                    );
                }
            }
        }
    }
}
