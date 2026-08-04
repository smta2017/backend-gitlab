<?php

namespace App\Services;

use App\Factories\RoleFactoryInterface;
use App\Repositories\RoleRepository;
use App\Helpers\DataHelper;
use App\Entities\Role;
use App\Entities\User;
use App\Enums\Role as RoleEnum;
use Log;

class RoleService
{
    public $roles;
    public function __construct(RoleRepository $roles)
    {
        $this->roles = $roles;
    }

    /**
     * Get roles that the currently authenticated user can view
     * @param  User   $user current authenticated user
     * @return Object       List of roles the current auth user can invite.
     */
    public function all(User $user)
    {
        $allowedRolesToInvite = [];
        if ($user->role_id === RoleEnum::SYSTEM_ADMIN) {
            $allowedRolesToInvite = [RoleEnum::SYSTEM_ADMIN, RoleEnum::MASTER_ASSESSOR, RoleEnum::ASSESSOR, RoleEnum::ADVISOR, RoleEnum::QUALITY, RoleEnum::EXECUTIVE_MANAGER];
        }
        if ($user->role_id === RoleEnum::MASTER_ASSESSOR) {
            $allowedRolesToInvite = [RoleEnum::ASSESSOR];
        }
        if ($user->role_id === RoleEnum::ENTITY_COORDINATOR) {
            $allowedRolesToInvite = [RoleEnum::ENTITY_USER];
        }
        return $this->roles->findWhereIn('id', $allowedRolesToInvite);
    }


    /**
     * Get roles that the currently authenticated user can filter with
     * @param  User   $user current authenticated user
     * @return Object       List of roles the current auth user can invite.
     */
    public function getRolesFilters(User $user)
    {
        $allowedRolesToInvite = [];
        if ($user->role_id === RoleEnum::SYSTEM_ADMIN) {
            $allowedRolesToInvite = [RoleEnum::SYSTEM_ADMIN, RoleEnum::MASTER_ASSESSOR, RoleEnum::ASSESSOR, RoleEnum::ADVISOR, RoleEnum::ENTITY_COORDINATOR, RoleEnum::QUALITY, RoleEnum::EXECUTIVE_MANAGER];
        }
        if ($user->role_id === RoleEnum::MASTER_ASSESSOR) {
            $allowedRolesToInvite = [RoleEnum::ASSESSOR];
        }
        if ($user->role_id === RoleEnum::ENTITY_COORDINATOR) {
            $allowedRolesToInvite = [RoleEnum::ENTITY_USER];
        }
        return $this->roles->findWhereIn('id', $allowedRolesToInvite);
    }
}
