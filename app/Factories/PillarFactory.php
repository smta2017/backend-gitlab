<?php

namespace App\Factories;

use App\Entities\Pillar;
use App\Helpers\DataHelper;
use App\Repositories\PillarRepository;

/**
 * Class PillarFactory.
 *
 * @package namespace App\Factories;
 */
class PillarFactory implements PillarFactoryInterface
{
    public function __construct(private readonly PillarRepository $pillars)
    {

    }

    public function create(array $attributes = []): Pillar
    {
        $allowedKeys = [
            "name:en",
            "name:ar",
            "description:en",
            "description:ar",
            'added_by',
            'assessment_id'
        ];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
        return $this->pillars->create($args);
    }
}
