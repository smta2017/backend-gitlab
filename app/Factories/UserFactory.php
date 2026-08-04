<?php

namespace App\Factories;

use App\Repositories\AdvisorRepository;
use App\Repositories\UserRepository;
use App\Entities\User;
use App\Entities\Advisor;


/**
 * Class UserFactory.
 *
 * @package namespace App\Factories;
 */
class UserFactory implements UserFactoryInterface
{
    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    public function create(array $attributes = []) : User
    {
        $attributes['password'] = bcrypt($attributes['password']);
        $user = $this->users->create( $attributes );
        return $user;
    }
}
