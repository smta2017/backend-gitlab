<?php
namespace App\Exports;


use App\Entities\Campaign;
use App\Enums\AssessmentType;
use App\Services\CampaignService;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromView;


class CampaignFinalExport implements FromView
{
    use Exportable;

    protected $campaign;
    protected $locale;

    public function __construct(Campaign $campaign, string $locale, ReportService $reportService, CampaignService $campaignService)
    {
        $this->campaign = $campaign;
        $this->locale = $locale;
        $this->reportService = $reportService;
        $this->campaignService = $campaignService;
    }

    /**
     * @return array
     */
    public function view():View
    {
        $entities = $this->campaign->entitiesWithTrashed()->get();

        $data = [];
        $allpillars = [];
        foreach ($entities as $entity) {
            $entityData = [
                'entity' => $entity->name,
                'pillars' => []
            ];
            //get final score of this entity on campaign
            if($this->campaignService->isEntityFinishedCampaign($this->campaign, $entity)){
                $assessment_type = $this->campaignService->getAssessmentType($this->campaign, $entity);
                if($assessment_type == AssessmentType::SELF_ASSESSMENT){
                    $ratings = $this->reportService->getCampaignEntitySelfScores($this->campaign, $entity);
                }else if($assessment_type == AssessmentType::DEEP_DIVE){
                    $ratings = $this->reportService->getCampaignEntitySelfScores($this->campaign, $entity);
                }

                if(!empty($ratings)){
                    foreach ($ratings['full_ratings'] as $pillar){
                        $allpillars[md5($pillar['name'])] = $pillar['name'];
                        $entityData['pillars'][] = [
                            'name' => $pillar['name'],
                            'score' => $pillar['score']
                        ];
                    }
                }

            }

            $data[] = $entityData;
        }

        return view('exports.campaign_final', compact('data', 'allpillars'));
    }
}