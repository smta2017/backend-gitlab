<?php

namespace App\Services;

use App\Factories\SystemAdminFactoryInterface;
use App\Services\UserService;

class SystemAdminService
{
    public function __construct(SystemAdminFactoryInterface $systemAdminFactory, UserService $userService)
    {
        $this->systemAdminFactory = $systemAdminFactory;
        $this->userService = $userService;
    }

    public function create(array $attributes)
    {
        $user = $this->userService->create($attributes);
        $systemAdmin = $this->systemAdminFactory->create( ['user_id' => $user->id] );
        return $systemAdmin;
    }
}