<?php

namespace App\Factories;

use App\Repositories\RoleRepository;
use App\Entities\Role;

/**
 * Class RoleFactory.
 *
 * @package namespace App\Factories;
 */
class RoleFactory implements RoleFactoryInterface
{
    public function __construct(RoleRepository $roles)
    {
        $this->roles = $roles;
    }

    public function create(array $attributes = []) : Role
    {
        $role = $this->roles->create( $attributes );
        return $role;
    }

    public function updateOrCreate(array $findBy, array $data) : Role
    {

        $instance = $this->roles->makeModel()
            ->join('role_translations', 'role_translations.role_id', '=', 'roles.id')
            ->where($findBy)
            ->select('roles.*')
            ->first();

        if ($instance) {
            return $this->roles->update($data, $instance->id);
        }

        return $this->roles->create($data);
    }
}
