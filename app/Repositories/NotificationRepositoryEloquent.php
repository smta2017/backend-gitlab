<?php

namespace App\Repositories;

// use Prettus\Repository\Eloquent\BaseRepository;
use App\Entities\Notification;
use Prettus\Repository\Criteria\RequestCriteria;
use App\Repositories\LogsRepository;
use App\Entities\Logs;
use App\Validators\LogsValidator;
use App\Repositories\BaseRepository;

/**
 * Class LogsRepositoryEloquent.
 *
 * @package namespace App\Repositories;
 */
class NotificationRepositoryEloquent extends BaseRepository implements NotificationRepository
{
    /**
     * Specify Model class name
     *
     * @return string
     */
    public function model()
    {
        return Notification::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }
    
}
