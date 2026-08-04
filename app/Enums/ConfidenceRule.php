<?php

namespace App\Enums;

/**
 * Class ConfidenceRule.
 *
 * @package namespace App\Enums;
 */
abstract class ConfidenceRule extends Enum
{
    const
        ONE_QUESTION_HAS_MORE_THAN_ONE_DIFF_LEVEL = 1,
        THREE_OR_MORE_QUESTIONS_HAVE_ONE_DIFF_LEVEL = 2;
}
