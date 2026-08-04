<?php

namespace App\Services;

use App\Factories\AssessorFactoryInterface;
use App\Services\UserService;

class AssessorService
{
    public function __construct(AssessorFactoryInterface $assessor, UserService $userService)
    {
        $this->assessor = $assessor;
        $this->userService = $userService;
    }

    public function create(array $attributes)
    {
        $user = $this->userService->create($attributes);
        $assessor = $this->assessor->create( ['user_id' => $user->id] );
        return $assessor;
    }
}