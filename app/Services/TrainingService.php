<?php

namespace App\Services;

use App\Repositories\TrainingRepository;
use App\Helpers\DataHelper;
use  App\Enums\LogType;
use Log;


class TrainingService{

    public function __construct(TrainingRepository $trainings,
                                LogsService $logsService,
                                EntityService $entityService,
                                TrainingRepository $trainingRepository){
        $this->trainings = $trainings;
        $this->logsService = $logsService;
        $this->entityService = $entityService;
        $this->trainingRepository = $trainingRepository;
    }

    public function all(array $params){
        $perPage = $params['per_page'] ?? 10;
	    $paginate = $params['paginate'] ?? true;
	    $filters = $params['filters'] ?? [];
	    $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';
        $query = $this->trainings;

        if(!empty($sortBy) && !empty($sort)){
            $query = $query->OrderBy($sortBy,$sort);
        }

        $query = $query->filter($filters);

        if((is_string($paginate) && $paginate == "true") || (is_bool($paginate) && $paginate == true)) {
            $collection = $query->paginate($perPage);
        }else{
            $collection = $query->get();
        }

        return $collection;
    }

    public function getEntitytrainings(int $entity_id, array $params = []){
        $params['filters'][] = [
            'field' => 'entity_id',
            'value' => $entity_id,
            'operator' => '='
        ];
        return $this->all($params);
    }

    public function Create($entity_id, array $attributes){
        $attributes[0]['entity_id'] = $entity_id;

        $allowedKeys = [
            "year",
            "section",
            "type",
            "number_of_attendees",
            "number_of_hours",
            "entity_id"
        ];
        $args = DataHelper::filterArrayWithKeys($attributes[0], $allowedKeys);
        $training = $this->trainings->create($args);

        return $training;

    }

    public function getTraining($id){
        return $this->trainings->find($id);
    }

    public function softDelete($ids, $entity_id){
        $entity = $this->entityService->get($entity_id);

        $log_parameters = array(
            array(
                'parameter_name'=> LogType::entity_id,
                'parameter_value'=> $entity_id,
            ),array(
                'parameter_name'=> LogType::entity_name_en,
                'parameter_value' => $entity->translate('en')->name,

            )
//        ,array(
//                'parameter_name'=> LogType::entity_name_ar,
//                'parameter_value'=> $entity->translate('ar')->name,
//            )
        );
        $action_name = LogType::actions["delete_training"];
        $this->logsService->create_logs($action_name, $log_parameters);

        foreach($ids as $id){
            $this->trainings->delete($id);
        }
    }
    public function update($requestData, $entity_id, $training_id)
    {

        $training = $this->trainingRepository->find(['id' => $training_id]);

        if (!isset($training)){
            throw new \Exception("this training is not found");
        }

        $attributes[0]['entity_id'] = $entity_id;

        $allowedKeys = [
            "year",
            "section",
            "type",
            "number_of_attendees",
            "number_of_hours",
            "entity_id"
        ];

        $args = DataHelper::filterArrayWithKeys($requestData['training'][0], $allowedKeys);

        return $this->trainings->update($args, $training_id);
    }
    public function compare($entity_id,$added_trainings){
        $createdCollection = collect();
        $exist_trainings = $this->getEntitytrainings($entity_id)->pluck('id');

        // TODO: this is very stupid movement unless it's a business requirement which I think it's not
        if(empty($added_trainings) && $exist_trainings->isNotEmpty()){
            $this->softDelete($exist_trainings, $entity_id);
        } elseif($added_trainings) {
            $collection=collect();

            foreach($added_trainings as $added_training){
                if(array_key_exists('id',$added_training)){
                    $collection->push($added_training['id']);
                } else {
                    $this->create($entity_id,$added_training);
                    $createdCollection->push($added_training);
                }
            }
            $delete_items = array_diff($exist_trainings->toArray(),$collection->toArray());

            if(!empty($delete_items)){
                $this->softDelete($delete_items, $entity_id);
            }
        }
        return $createdCollection;
    }

}
?>
