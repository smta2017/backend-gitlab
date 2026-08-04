<?php

namespace App\Enums;

/**
 * Class AssessmentType.
 *
 * @package namespace App\Enums;
 */
abstract class AssessmentType extends Enum
{
    const
        DEEP_DIVE = 1,
        SELF_ASSESSMENT = 2,
        LIGHT = 3;
}
