<?php

use App\CampaignEntity;
use App\Entities\Campaign;
use App\Entities\User;
use App\Enums\Role;
use App\Services\CampaignService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  
     
    public function up(): void
    {
        $campaignService = app(CampaignService::class);

        $masters = User::whereRoleId(Role::MASTER_ASSESSOR)->first();

        $campaigns = Campaign::whereIn('status', [0, 1, 2, 3])->get();
        
        foreach ($campaigns as $campaign) {

            $currentUser = \Auth::loginUsingId($masters->id);
            \Auth::guard('api')->setUser($masters);

            $campaign = $campaignService->getCampaignWithEntitiesProgress($campaign->id, $currentUser);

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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
