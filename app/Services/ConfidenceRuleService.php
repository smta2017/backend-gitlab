<?php

namespace App\Services;

use App\Enums\ConfidenceRule as ConfidenceRuleEnum;
use App;

class ConfidenceRuleService
{
    public function __construct()
    {
        //
    }

    /**
     * Get confidence rules available.
     * @return array       List of confidence rules.
     */
    public function all() : array
    {
        $response = ConfidenceRuleEnum::getConstantsWithTranslations(['translate' => true, 'translate_file' => 'confidenceRule']);
        return $response;
    }
}
