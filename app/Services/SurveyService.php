<?php

namespace App\Services;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use App\Enums\SurveyQuestionData;
use App\Exports\CampaignFinalExport;
use App\Exports\EntityTrainingsExport;
use App\Exports\SurveyAnswersExport;
use App\Factories\SurveyEntityAnswerFactoryInterface;
use App\Factories\SurveyEntityDetailsFactoryInterface;
use App\Notifications\SurveyEmail;
use App\Repositories\SurveyEntityAnswerRepository;
use App\Repositories\SurveyEntityDetailsRepository;
use Exception;
use Maatwebsite\Excel\Exporter;
use RuntimeException;

class SurveyService
{
    public function __construct(
        SurveyEntityDetailsRepository       $surveyEntityDetails,
        SurveyEntityDetailsFactoryInterface $surveyEntityDetailsFactory,
        SurveyEntityAnswerRepository        $surveyEntityAnswer,
        SurveyEntityAnswerFactoryInterface  $surveyEntityAnswerFactory,
        private readonly Exporter           $excel,

    )
    {
        $this->surveyEntityDetails = $surveyEntityDetails;
        $this->surveyEntityDetailsFactory = $surveyEntityDetailsFactory;
        $this->surveyEntityAnswer = $surveyEntityAnswer;
        $this->surveyEntityAnswerFactory = $surveyEntityAnswerFactory;

    }


    public function getEntitySurveyDetailsAndAnswers(int $campaignID, int $entityID)
    {

        /** @var User|null $currentUser */
        $currentUser = auth("api")->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }

        $surveyData = [];
        $surveyEntityDetails = $this->surveyEntityDetails->getCampaignEntitySurveyDetails($campaignID, $entityID);

        if ($surveyEntityDetails->count() > 0) {
            $surveyMainDetails = $surveyEntityDetails->get()->first();

            $surveyData["questionAnswers"] = [];
            $surveyEntityAnswers = $this->surveyEntityAnswer->getSurveyEntityAnswers($surveyMainDetails->id);

            $surveyData["notes"] = $surveyMainDetails->notes;
            $surveyData["suggestions"] = $surveyMainDetails->suggestions;
            $surveyData["createdDate"] = $surveyMainDetails->created_at;
            $surveyData["entityName"] = $surveyMainDetails->entity->name;
            $surveyData["campaignName"] = $surveyMainDetails->campaign->name;


            if ($surveyEntityAnswers->count() > 0) {
                foreach ($surveyEntityAnswers->get() as $answer) {
                    $surveyData["questionAnswers"][$answer->question_id] = $answer->answer;
                }

            }
        }

        return $surveyData;
    }

    public function submitSurveyAnswers(array $requestData, Campaign $campaign, Entity $entity)
    {
        /** @var User|null $currentUser */
        $currentUser = auth("api")->user();

        if ($currentUser === null) {
            throw new RuntimeException("User Not found", 401);
        }

        $answers = $requestData['answers'];
        if (!$currentUser->isEntityCoordinator() || $currentUser->id != $entity->entity_coordinator_id) {
            throw new RuntimeException(__('auth.notauthorized'), 401);
        }

        $surveyData['campaign_id'] = $campaign->id;
        $surveyData['entity_id'] = $entity->id;
        $surveyData['notes'] = $requestData['notes'];
        $surveyData['suggestions'] = $requestData['suggestions'];

        $addedSurveyData = $this->surveyEntityDetailsFactory->create($surveyData);

        if (isset($addedSurveyData->id)) {
            foreach ($answers as $answer) {
                $surveyAnswerData['survey_entity_details_id'] = $addedSurveyData->id;
                $surveyAnswerData['question_id'] = $answer['questionId'];
                $surveyAnswerData['answer'] = $answer['answer'];
                $this->surveyEntityAnswerFactory->create($surveyAnswerData);
            }

        }


    }


    public function surveyEntityDetailsAndAnswersResponse($entitySurveyQuestionsDetailsAndAnswers)
    {
        $data = [];
        $data['isSurveyCompleted'] = true;
        $data['suggestions'] = $entitySurveyQuestionsDetailsAndAnswers['suggestions'];
        $data['notes'] = $entitySurveyQuestionsDetailsAndAnswers['notes'];


        $answers = [];
        foreach ($entitySurveyQuestionsDetailsAndAnswers['questionAnswers'] as $questionId => $answer) {
            $answers[] = ["questionId" => $questionId, "answer" => $answer];
        }
        $data['answers'] = $answers;

        return $data;
    }

    public function surveyQuestionsResponse($answers = null)
    {
        $surveyQuestions = SurveyQuestionData::getSurveyQuestions();
        $surveyData = [];
        foreach ($surveyQuestions as $section => $questions) {

            $questionsArray = [];
            foreach ($questions as $questionId => $question) {
                $questionData = [
                    "id" => $questionId,
                    "question" => $question,
                    "description" => "",
                    "translations" => [
                        [
                            "name" => $question,
                            "locale" => "ar"
                        ],
                        [
                            "name" => $question,
                            "locale" => "en"
                        ]
                    ],
                ];
                if ($answers !== null) {
                    $questionData['answer'] = $answers[$questionId];
                }
                $questionsArray[] = $questionData;

            }


            $surveyData[] = [
                "name" => $section,
                "description" => "",
                "translations" => [
                    [
                        "name" => $section,
                        "locale" => "ar"
                    ],
                    [
                        "name" => $section,
                        "locale" => "en"
                    ]
                ],
                "questions" => $questionsArray,
            ];
        };
        return $surveyData;
    }

    public function getAllSurveyAnswers($year)
    {
        $surveyData = [];
        $allSurveyData = $this->surveyEntityDetails->getAllCampaignEntitySurveyDetails($year);

        if ($allSurveyData->count() > 0) {
            foreach ($allSurveyData->get() as $surveyEntityDetails) {
                $entitySurveyData = [];
                $entitySurveyData["notes"] = $surveyEntityDetails->notes;
                $entitySurveyData["suggestions"] = $surveyEntityDetails->suggestions;
                $entitySurveyData["createdDate"] = $surveyEntityDetails->created_at;
                $entitySurveyData["entityName"] = $surveyEntityDetails->entity->name;
                $entitySurveyData["campaignName"] = $surveyEntityDetails->campaign->name;
                $entitySurveyData["questionAnswers"] = [];

                $surveyEntityAnswers = $this->surveyEntityAnswer->getSurveyEntityAnswers($surveyEntityDetails->id);
                if ($surveyEntityAnswers->count() > 0) {
                    foreach ($surveyEntityAnswers->get() as $answer) {
                        $entitySurveyData["questionAnswers"][$answer->question_id] = $answer->answer;
                    }

                }
                $surveyData[] = $entitySurveyData;
            }
        }
        return $surveyData;

    }

    public function getAllQuestions()
    {
        $surveyQuestionsDetails = SurveyQuestionData::getSurveyQuestions();
        $questionsArray = [];
        foreach ($surveyQuestionsDetails as $section => $questions) {
            foreach ($questions as $questionId => $question) {
                $questionsArray[] = $question;
            }
        }
        return $questionsArray;
    }

    /**
     * @param $year
     * @return bool|string
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function generateSurveyExcelReport($year): bool|string
    {
        $filename = "survey_answers_" . $year . ".xlsx";
        $result = $this->excel->store(new SurveyAnswersExport($year, "", $this), "public/$filename", null,null);

        if ($result) {
            return $filename;
        }
        return false;
    }

    public function createFileToken($filename): string
    {
        return md5("Download " . $filename);
    }

    public function isSurveySubmitted(Campaign $campaign, Entity $entity)
    {
        $surveyEntityDetails = $this->surveyEntityDetails->getCampaignEntitySurveyDetails($campaign->id, $entity->id);
        return $surveyEntityDetails->count() > 0;

    }

    public function sendSurveyEmail(Campaign $campaign, Entity $entity)
    {
        $entityCoordinator = $entity->entityCoordinator;
        $entityCoordinator->notify(new SurveyEmail($campaign->id, $entity->id));

    }

}
