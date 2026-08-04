<?php 
namespace App\Services;

use App\Entities\User;
use App\Repositories\LogsRepository;
use App\Helpers\DataHelper;
use  App\Enums\LogType;
use App\Repositories\NotificationRepository;
use \Illuminate\Database\Eloquent\Collection;

class NotificationService{

    public function __construct(NotificationRepository $notifications){
        $this->notifications = $notifications;
    }

    public function all(array $params){
        $perPage = $params['per_page'] ?? 10;
	    $paginate = $params['paginate'] ?? true;
	    $filters = $params['filters'] ?? [];
	    $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';

        $query = $this->notifications;

        if(!empty($filters)) {
            $query = $query->filter($filters);
        }

	    if(!empty($sortBy) && !empty($sort)){
            $query = $query->OrderBy($sortBy,$sort);
	    }

	    if($paginate === true || $paginate === "true") {
		    $collection = $query->paginate($perPage);
	    }else{
		    $collection = $query->get();
        }
        return $collection;
    }

    public function Create(array $attributes){
        $allowedKeys = [
            'campaign_id',
            'entity_id',
            'user_id',
            'role_id',
            'type'
		];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
        return $this->notifications->create($args);
    }
}