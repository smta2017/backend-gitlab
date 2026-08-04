<?php

namespace App\Http\Controllers\API\V1;
use App\Enums\LogType;
use App\Services\LogsService;
use App\Services\TrainingService;
use App\Services\EntityService;
use Illuminate\Http\Request;
use App\Http\Requests;
use App\Http\Requests\API\V1\Training\TrainingCreateRequest;
use App\Http\Requests\API\V1\Training\TrainingUpdateRequest;
use App\Repositories\TrainingRepository;
use App\Http\Controllers\Controller;
use App\Entities\Training;
use App\Helpers\API\Client as ApiClient;

/**
 * Class TrainingsController.
 *
 * @package namespace App\Http\Controllers;
 */
class TrainingsController extends Controller
{
    /**
     * @var TrainingRepository
     */
    protected $trainingService;

    /**
     * @var TrainingValidator
     */
    // protected $validator;

    /**
     * TrainingsController constructor.
     *
     * @param TrainingRepository $repository
    //  * @param TrainingValidator $validator
     */
    public function __construct(TrainingService $trainingService, EntityService $entityService, LogsService $logsService)
    {
        $this->trainingService = $trainingService;
        $this->entityService = $entityService;
        $this->logsService = $logsService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($entity_id, Request $request)
    {
		// ApiClient::validateUserCan('view_all', new Training());
        try{
            $trainings = $this->trainingService->getEntitytrainings($entity_id, $request->all());
			// ApiClient::validateUserCan('view_all', new Training());
        } catch (\Exception $e) {
            return ApiClient::respondError(500, __('trainings.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('trainings.listing.success'), compact('trainings'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  App\Http\Requests\API\V1\Training\TrainingCreateRequest $request
     *
     * @return \Illuminate\Http\Response
     *
     * @throws \Prettus\Validator\Exceptions\ValidatorException
     */
    public function store($entity_id,TrainingCreateRequest $request)
    {
		 //ApiClient::validateUserCan('create', new Training());
        try {
            $requestData =  $request->input("training");
            $training = $this->trainingService->create($entity_id, $requestData);


            //logs: create new training
            $entity = $this->entityService->get($entity_id);
            $log_parameters = array(
                array(
                    'parameter_name'=> LogType::entity_id,
                    'parameter_value'=> $entity_id,
                ),array(
                    'parameter_name'=> LogType::entity_name_en,
                    'parameter_value' => $entity->translate('en')->name,
                )
//                ,array(
//                    'parameter_name'=> LogType::entity_name_ar,
//                    'parameter_value'=> $entity->translate('ar')->name,
//                )
            );
            $action_name = LogType::actions["create_new_training"];
            $this->logsService->create_logs($action_name, $log_parameters);

        } catch (\Exception $e) {
            return ApiClient::respondError(500, __('trainings.creation.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('trainings.creation.success'), compact('training'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id ,Training $training )
    {
		// ApiClient::validateUserCan('view', $training);
        try{
            $training = $this->trainingService->getTraining($training['id']);
        }
        catch (\Exception $e) {
            return ApiClient::respondError(500, __('training.view.failed'), $e->getMessage());
        }

        return ApiClient::respondSuccess(__('training.details'), compact('training'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  App\Http\Requests\API\V1\Training\TrainingUpdateRequest $request
     * @param  string            $id
     *
     * @return Response
     *
     */
    public function update(TrainingUpdateRequest $request, $id, $training_id)
    {
        try {
            $requestData = $request->all();
            $training = $this->trainingService->update($requestData, $id, $training_id);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, __('training.updated.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('training.updated.successfully'), compact('training'));

    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int $id
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($entity_id, $training_id )
    {
        try{
            $deleted = $this->trainingService->softDelete([$training_id] , $entity_id);
			// ApiClient::validateUserCan('delete', $deleted);
        }
        catch (\Exception $e) {
            return ApiClient::respondError(500, __('training.deleted.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(__('training.deleted.successfully'), compact('deleted'));
    }
}
