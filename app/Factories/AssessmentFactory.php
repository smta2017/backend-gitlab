<?php

namespace App\Factories;

use App\Entities\Assessment;
use App\Entities\Pillar;
use App\Helpers\DataHelper;
use App\Repositories\AssessmentRepository;
use App\Repositories\PillarRepository;

/**
 * Class AssessmentFactory.
 *
 * @package namespace App\Factories;
 */
class AssessmentFactory implements AssessmentFactoryInterface
{
    public function __construct(AssessmentRepository $assessments, PillarRepository $pillars)
    {
        $this->assessments = $assessments;
        $this->pillars = $pillars;
    }

    /**
     * @param array $attributes
     * @return Assessment
     */
    public function create(array $attributes = []): Assessment
    {
        $allowedKeys = [
            'added_by',
            'name:en',
            'name:ar',
            'assessment_type',
            'assessment_year'
        ];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
        return $this->assessments->create($args);
    }
}
