<?php

namespace App\Enums;

/**
 * Class AdvisorRating.
 *
 * @package namespace App\Enums;
 */
abstract class AdvisorRating extends Enum
{
    const
        APPROVED = 1,
        REJECTED = 2;
}
