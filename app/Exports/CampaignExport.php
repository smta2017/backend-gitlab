<?php
namespace App\Exports;

use App\Services\CampaignService;
use App\Services\RatingService;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use App\Entities\Campaign;

class CampaignExport implements WithMultipleSheets
{
    use Exportable;

    protected $campaign;
    protected $locale;

    public function __construct(Campaign $campaign, string $locale, RatingService $ratingService, CampaignService $campaignService)
    {
        $this->campaign = $campaign;
        $this->locale = $locale;
        $this->ratingService = $ratingService;
        $this->campaignService = $campaignService;
    }

    /**
     * @return array
     */
    public function sheets(): array
    {
        $sheets = [];
		$currentUser = auth('api')->user();
        $entities = $this->campaign->entitiesWithTrashed($currentUser)->get();

        foreach ($entities as $entity) {
	        /*if(
                ( $currentUser->isEntityCoordinator() && $this->campaign->isSelfAssessmentSubmitted($entity, $currentUser) ) ||
                ( $currentUser->isAssessor() && $this->campaign->isSelfAssessmentSubmitted($entity) ) ||
                $currentUser->isMasterAssessor() ||
                $currentUser->isAdmin() ||
                $currentUser->isAdvisor()
            ) {*/
		        $sheets[] = new CampaignPerEntitySheet( $this->campaign, $entity, $this->locale, $this->ratingService, $this->campaignService );
	        //}
        }
        // for ($month = 1; $month <= 12; $month++) {
        //     $sheets[] = new CampaignPerEntitySheet($this->year, $month);
        // }
        return $sheets;
    }
}