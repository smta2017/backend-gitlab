<?php

namespace App\Services;

use App\Factories\MasterAssessorFactoryInterface;
use App\Services\UserService;

class MasterAssessorService
{
    public function __construct(MasterAssessorFactoryInterface $masterAssessorFactory, UserService $userService)
    {
        $this->masterAssessorFactory = $masterAssessorFactory;
        $this->userService = $userService;
    }

    public function create(array $attributes)
    {
        $user = $this->userService->create($attributes);
        $masterAssessor = $this->masterAssessorFactory->create( ['user_id' => $user->id] );
        return $masterAssessor;
    }
}