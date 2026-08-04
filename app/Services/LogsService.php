<?php
namespace App\Services;

use App\Entities\User;
use App\Repositories\LogsRepository;
use App\Helpers\DataHelper;
use  App\Enums\LogType;
use \Illuminate\Database\Eloquent\Collection;

class LogsService{

    public function __construct(LogsRepository $logs){
        $this->logs = $logs;
    }

    public function all(array $params){
        $perPage = $params['per_page'] ?? 10;
	    $paginate = $params['paginate'] ?? true;
	    $filters = $params['filters'] ?? [];
	    $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';
        $finished = $params['finished'] ?? false;

        $query = $this->logs;

        if(!empty($filters)) {
            $query = $query->filter($filters);
        }

        if($finished === "true" || $finished === true){
            $query = $query->whereHas('parameters', function($innerQuery){
                $innerQuery->where('parameter_name', '=', 'campaign_at_last')
                    ->where('parameter_value', '=', '1');
            });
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
			'user_id',
            'actor_name',
            'actor_email',
            'action_name',
		];
        $args = DataHelper::filterArrayWithKeys($attributes, $allowedKeys);
        $logs = $this->logs->create($args);
        return $logs;
    }

    public function createParameters($loginstance ,array $parameters){
        $logs = $loginstance->parameters()->createMany($parameters);
        return $logs;
    }

    public function create_logs($action_name ,$log_parameters = [],User $user = NULL): void
    {
        if(!$user){
            $user = auth("api")->user();
         }

		$user_name = $user->first_name .(' ').  $user->last_name ;
        $user_id = $user->id;
		$user_email= $user->email;
		$log_attributes = [
            'user_id' => $user_id,
            'actor_name' => $user_name,
            'actor_email' => $user_email,
            'action_name'=> $action_name,
        ];
        $loginstance = $this->create($log_attributes);
        $this->createParameters($loginstance , $log_parameters);
	}

	public function getAllActions(){
        $actions = LogType::actions;
        $output = [];

        if(!empty($actions)){
            foreach ($actions as $action){
                $output[] = [
                    'value' => $action,
                    'label_en' => trans("logs.actions.".$action.".label", [], "en"),
                    'label_ar' => trans("logs.actions.".$action.".label", [], "ar")
                ];
            }
        }
        return $output;
    }
}

?>
