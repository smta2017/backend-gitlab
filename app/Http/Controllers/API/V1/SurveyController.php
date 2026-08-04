<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Enums\SurveyQuestionData;
use App\Helpers\API\Client as ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\Survey\SubmitSurveyRequest;
use App\Jobs\SendSurveyReminderEmailJob;
use App\Notifications\SurveyEmail;
use App\Services\CampaignService;
use App\Services\NotificationService;
use App\Services\SurveyService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Contracts\Routing\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

class SurveyController extends Controller
{
   public  $surveyService;
   public  $campaignService;

    public function __construct(SurveyService $surveyService, CampaignService $campaignService)
    {
        $this->surveyService = $surveyService;
        $this->campaignService = $campaignService;
    }

    public function getSurveyQuestions()
    {

        $data = ["sections" => $this->surveyService->surveyQuestionsResponse()];

        return ApiClient::respondSuccess(__('SurveyQuestions.success'), $data);

    }

    public function getEntitySurveyQuestionsAnswers(Campaign $campaign, Entity $entity)
    {

        $entitySurveyQuestionsDetailsAndAnswers = $this->surveyService->getEntitySurveyDetailsAndAnswers($campaign->id, $entity->id);

        $data = [];
        if (count($entitySurveyQuestionsDetailsAndAnswers) > 0) {
            $data = $this->surveyService->surveyEntityDetailsAndAnswersResponse($entitySurveyQuestionsDetailsAndAnswers);
        }

        if (count($data) > 0)
            return ApiClient::respondSuccess(__('GetSurveyQuestionsAnswers.success'), $data);
        else {
            $data['isSurveyCompleted'] = false;
            return ApiClient::respondSuccess(__('GetSurveyQuestionsAnswers.success'), $data);

        }

    }

    public function SubmitSurveyQuestionsAnswers(Campaign $campaign, Entity $entity, SubmitSurveyRequest $request, NotificationService $notificationService)
    {
        $requestData = $request->only(['answers', 'suggestions', 'notes']);

        $entitySurveyQuestionsDetailsAndAnswers = $this->surveyService->getEntitySurveyDetailsAndAnswers($campaign->id, $entity->id);

        if (count($entitySurveyQuestionsDetailsAndAnswers) > 0) {
            $data = $this->surveyService->surveyEntityDetailsAndAnswersResponse($entitySurveyQuestionsDetailsAndAnswers);
        } else {

            if ($this->isEntityCompleted($campaign, $entity)) {
                $this->surveyService->submitSurveyAnswers($requestData, $campaign, $entity);
                $data = $this->surveyService->surveyEntityDetailsAndAnswersResponse($this->surveyService->getEntitySurveyDetailsAndAnswers($campaign->id, $entity->id));
            } else {
                return ApiClient::respondError(500, __('You have to complete the Assessment first before  submit the Survey.'));
            }

        }

        return ApiClient::respondSuccess(__('SubmitSurveyQuestionsAnswers.success'), $data);


    }

    public function isEntityCompleted(Campaign $campaign, Entity $entity)
    {
        return $this->campaignService->getCampaignEntityProgress($campaign, $entity)['completed'] == 1;
    }

    public function isSurveySubmitted(Campaign $campaign, Entity $entity)
    {
        return $this->surveyService->isSurveySubmitted($campaign, $entity);
    }


    public function sendReminderEmailToAllEntities()
    {
        $campaigns = $this->campaignService->getAllActiveCampaigns();
        /** @var Campaign $campaign */
        foreach ($campaigns as $campaign) {
            foreach ($campaign->entities as $entity) {
                if ($this->isEntityCompleted($campaign, $entity) && !$this->isSurveySubmitted($campaign, $entity)) {
                    $this->surveyService->sendSurveyEmail($campaign, $entity);
                }
            }
        }

        return ApiClient::respondSuccess(__('sendReminderEmailToAllEntities.success'));

    }

    public function sendReminderEmailToSpecificEntity(Campaign $campaign, Entity $entity)
    {

        $this->surveyService->sendSurveyEmail($campaign, $entity);

        return ApiClient::respondSuccess(__('sendReminderEmailToSpecificEntity.success'));

    }

    /**
     * for reports tap get campaigns related to one year based on your role
     * @param Request $request
     * @return ResponseFactory|Response
     */

    public function exportSurveyReport(Request $request): Response|ResponseFactory
    {

        try {
            $requestData = $request->all();
            $year = $requestData['year'] ?? date('Y', time());
            $sheet = $this->surveyService->generateSurveyExcelReport($year);
            $token = $this->surveyService->createFileToken($sheet);
            $url = route('getFile', [$sheet, $token]);

            //$url = str_replace('10.110.128.17', 'ma-test-prod.adaa.gov.sa/maapi', $url);

            //$url = str_replace('10.110.128.17', 'ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', 'ma-stg.adaa.gov.sa', $url);
            $url = str_replace('10.110.119.42', 'ma-stg.adaa.gov.sa', $url);

            $url = $this->filterUrlDependOnEnv($url);

            return ApiClient::respondSuccess(__('exportSurveyReport.success'), compact('sheet', 'url'));
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('exportSurveyReport.failed'), $e->getMessage());
        }

    }


    public function filterUrlDependOnEnv($url){

        if (env('APP_ENV') == 'production') {
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma.adaa-be.adaa.gov.sa', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', 'ma.adaa.gov.sa', $url);
            $url = str_replace('ma-be.adaa.gov.sa', 'ma.adaa.gov.sa', $url);

        }elseif (env('APP_ENV') == 'staging'){
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-stg.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', '10.110.119.42', $url);
            $url = str_replace('10.110.119.42', '10.110.119.42', $url);

        }elseif (env('APP_ENV') == 'development'){
            $url = str_replace('localhost', '10.110.128.17', $url);
            $url = str_replace('ma-dev-be.adaa.gov.sa', 'ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('ma-stg-be.adaa.gov.sa', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('http://127.0.0.1:9090', 'https://ma-dev.adaa.gov.sa/maapi', $url);
            $url = str_replace('10.110.128.17', '10.110.87.19', $url);
            $url = str_replace('10.110.119.42', '10.110.87.19', $url);

        }else{

        }

        return $url;
    }

}
