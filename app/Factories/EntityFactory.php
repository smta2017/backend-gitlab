<?php

namespace App\Factories;

use App\Entities\Entity;
use App\Helpers\DataHelper;
use App\Repositories\EntityRepository;

/**
 * Class EntityFactory.
 *
 * @package namespace App\Factories;
 */
class EntityFactory implements EntityFactoryInterface
{
    public function __construct(EntityRepository $entities)
    {
        $this->entities = $entities;
    }

    public function create(array $attributes = []) : Entity
    {
        $entity = $this->entities->create( $attributes );
        return $entity;
    }
}
