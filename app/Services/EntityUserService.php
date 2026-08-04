<?php

namespace App\Services;

use App\Factories\EntityUserFactoryInterface;
use App\Services\UserService;
use App\Entities\Entity;

class EntityUserService
{
    public function __construct(EntityUserFactoryInterface $entityUser, UserService $userService)
    {
        $this->entityUser = $entityUser;
        $this->userService = $userService;
    }

    public function create(array $attributes, Entity $entity)
    {
        $user = $this->userService->create($attributes);
        $entityUser = $this->entityUser->create( [
            'user_id' => $user->id,
            'entity_id' => $entity->id
        ] );
        return $entityUser;
    }
}
