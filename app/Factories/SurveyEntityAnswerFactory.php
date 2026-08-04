<?php

namespace App\Factories;

use App\Entities\SurveyEntityAnswer;
use App\Helpers\DataHelper;
use App\Repositories\SurveyEntityAnswerRepository;

/**
 * Class SurveyEntityAnswerFactory.
 *
 * @package namespace App\Factories;
 */
class SurveyEntityAnswerFactory implements SurveyEntityAnswerFactoryInterface
{
    public function __construct(SurveyEntityAnswerRepository $surveyEntityAnswer)
    {
        $this->surveyEntityAnswer = $surveyEntityAnswer;
    }

    public function create(array $attributes = []) : SurveyEntityAnswer
    {
        $allowedKeys = [
            "survey_entity_details_id",
            "question_id",
            "answer"
        ];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);

        return $this->surveyEntityAnswer->updateOrCreate(['survey_entity_details_id' => $args['survey_entity_details_id'],'question_id' => $args['question_id'],'answer' => $args['answer']], $args );
    }
}
