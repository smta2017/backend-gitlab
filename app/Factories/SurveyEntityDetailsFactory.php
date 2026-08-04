<?php

namespace App\Factories;

use App\Entities\SurveyEntityAnswer;
use App\Entities\SurveyEntityDetails;
use App\Helpers\DataHelper;
use App\Repositories\SurveyEntityDetailsRepository;

/**
 * Class SurveyEntityDetailsFactory.
 *
 * @package namespace App\Factories;
 */
class SurveyEntityDetailsFactory implements SurveyEntityDetailsFactoryInterface
{
    public function __construct(SurveyEntityDetailsRepository $surveyEntityDetails)
    {
        $this->surveyEntityDetails = $surveyEntityDetails;
    }

    public function create(array $attributes = []) : SurveyEntityDetails
    {
        $allowedKeys = [
            "campaign_id",
            "entity_id",
            "notes",
            "suggestions"
        ];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);

        return $this->surveyEntityDetails->updateOrCreate(['campaign_id' => $args['campaign_id'],'entity_id' => $args['entity_id'],'notes' => $args['notes'],'suggestions' => $args['suggestions'],'created_at' => now()], $args );
    }
}
