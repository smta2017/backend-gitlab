<?php

namespace App\Repositories;

use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\UserRepository;
use App\Entities\User;
use App\Validators\UserValidator;
use App\Enums\Role as RoleEnum;
use Auth;

/**
 * Class UserRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class UserRepositoryEloquent extends BaseRepository implements UserRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return User::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    /**
     * Scope a query to only include users auth User Can access.
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function authorize()
    {
        $authUser = Auth('api')->user();
        $allowedRoles = [100];
        if ($authUser->role_id === RoleEnum::SYSTEM_ADMIN) {
            $allowedRoles = [RoleEnum::SYSTEM_ADMIN, RoleEnum::MASTER_ASSESSOR, RoleEnum::ASSESSOR, RoleEnum::ADVISOR, RoleEnum::QUALITY, RoleEnum::EXECUTIVE_MANAGER, RoleEnum::ENTITY_COORDINATOR, RoleEnum::ENTITY_USER];
        }
        if ($authUser->role_id === RoleEnum::MASTER_ASSESSOR) {
            $allowedRoles = [RoleEnum::ASSESSOR];
        }
        if ($authUser->role_id === RoleEnum::ENTITY_COORDINATOR) {
            $allowedRoles = [RoleEnum::ENTITY_USER];
        }
        $this->model = $this->model->whereIn('role_id', $allowedRoles);

        return $this;
    }
    public function withTrashed()
    {
        $this->model = $this->model->withTrashed();
        return $this;
    }
}
