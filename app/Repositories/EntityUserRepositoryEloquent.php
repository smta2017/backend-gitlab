<?php

namespace App\Repositories;

use App\Entities\Entity;
use App\Entities\User;
use Prettus\Repository\Eloquent\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Entities\EntityUser;
use App\Validators\EntityUserValidator;

/**
 * Class EntityUserRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class EntityUserRepositoryEloquent extends BaseRepository implements EntityUserRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return EntityUser::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    public function assignUserEntity(User $user, Entity $entity)
    {
    	$this->create(['user_id' => $user->id, 'entity_id' => $entity->id]);
    }
    
}
