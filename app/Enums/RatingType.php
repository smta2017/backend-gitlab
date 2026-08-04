<?php

namespace App\Enums;

use App\Entities\SubmittedCampaigns;

/**
 * Class RatingType.
 *
 * @package namespace App\Enums;
 */
abstract class RatingType extends Enum
{
    const
        SELF = 1,
        ASSESSOR = 2,
        ADVISOR = 3,
        MATURITY_OLD = 4,
        QUALITY = 5,
        MATURITY = SubmittedCampaigns::FINAL_STAGE; //9
}
