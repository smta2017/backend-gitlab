<?php

namespace App\Services;

use App\Factories\EntityCoordinatorFactoryInterface;
use App\Services\UserService;
use App\Entities\Entity;

class EntityCoordinatorService
{
    public function __construct(EntityCoordinatorFactoryInterface $entityCoordinator, UserService $userService)
    {
        $this->entityCoordinator = $entityCoordinator;
        $this->userService = $userService;
    }

    public function create(array $attributes, Entity $entity)
    {
        $user = $this->userService->create($attributes);
        $entityCoordinator = $this->entityCoordinator->create( ['user_id' => $user->id] );
        $entity->entityCoordinator()->associate($entityCoordinator);
		$entity->save();
        return $entityCoordinator;
    }
}
