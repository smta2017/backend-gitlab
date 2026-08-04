<?php

namespace App\Enums;

/**
 * Class Role.
 *
 * @package namespace App\Enums;
 */
abstract class Role extends Enum
{
    const
        SYSTEM_ADMIN = 1,
        MASTER_ASSESSOR = 2,
        ASSESSOR = 3,
        ADVISOR = 4,
        ENTITY_COORDINATOR = 5,
        ENTITY_USER = 6,
        QUALITY = 7,
        EXECUTIVE_MANAGER = 8;
}
