<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Campaign;
use App\Entities\Entity;
use App\Entities\User;
use App\Enums\AssessmentType;
use App\Enums\ReportType;
use App\Http\Requests\API\V1\Entity\UpdateEntityRequest;
use App\Jobs\BulkEntityInsertJob;
use App\Rules\IdNumberRule;
use App\Services\CampaignService;
use App\Services\TrainingService;
use Exception;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\EntityService;
use App\Services\UserService;
use App\Http\Requests\API\V1\Entity\CreateRequest;
use App\Helpers\API\Client as ApiClient;
use  App\Enums\LogType;
use App\Helpers\EntitiesLookup;
use App\Http\Resources\EntitieResource;
use App\Http\Resources\EntityCollection;
use App\Http\Resources\EntityResource;
use App\Services\LogsService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\Response;

class EntityController extends Controller
{
    public $entityService;
    public $userService;
    public $trainingService;
    public $logsService;
    public $campaignService;

    public function __construct(EntityService $entityService, UserService $userService, LogsService $logsService, TrainingService $trainingService, CampaignService $campaignService)
    {
        $this->entityService = $entityService;
        $this->userService = $userService;
        $this->trainingService = $trainingService;
        $this->logsService = $logsService;
        $this->campaignService = $campaignService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response|ResponseFactory
     */
    public function index(Request $request)
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        if (
            !$currentUser->isAdmin() &&
            !$currentUser->isEntityCoordinator() &&
            !$currentUser->isAssessor() &&
            !$currentUser->isAdvisor() &&
            !$currentUser->isMasterAssessor()
        ) {
            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }
        //ApiClient::validateUserCan('view_all',new Entity());
        //	    $currentUser = auth('api')->user();
        $entities = $this->entityService->all($request->all(), $currentUser);

        return ApiClient::respondSuccess(__('entities.listing.success'), compact('entities'));
    }

    /**
     * Display a listing of available entities for campaign create.
     *
     * @return Response|ResponseFactory
     */
    public function availableEntities(Request $request)
    {
        try {
            $entities = $this->entityService->getAvailableEntities($request->all());
            return ApiClient::respondSuccess(__('entities.listing.success'), compact('entities'));
        } catch (Exception $e) {
            return ApiClient::respondSuccess(__('entities.listing.failed'), $e->getMessage());
        }
    }

    /**
     * Display a listing of correct entities for entity create.
     *
     * @return Response|ResponseFactory
     */
    public function verifyEntities(Request $request)
    {
        $entities = $this->entityService->getVerifyEntities();

        $entities = EntitieResource::collection($entities);
        return ApiClient::respondSuccess('verify entities', compact('entities'));
    }

    public function lookupSync(Request $request)
    {
        $entitiesLookup = new EntitiesLookup($this->campaignService);

        if ($entitiesLookup->syncStatus()) {
            return ApiClient::respondSuccess('Lookup sync successfully!');
        }
    }


    public function bulkAdd(Request $request): Response|ResponseFactory
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        error_log(json_encode($request->header()));
        $token = $request->header()['authorization'][0];
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls'
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('uploads');
            BulkEntityInsertJob::dispatch($path, $currentUser, $token)->onQueue(env("SERVER_ID"));

            return ApiClient::respondSuccess(__('File uploaded successfully and is now being processed. You will receive an email with the results shortly.'));
        }
        return ApiClient::respondError('invalid file ', "accept excel files only");
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param CreateRequest $request
     * @return Response|ResponseFactory
     */
    public function store(CreateRequest $request)
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        if (!$currentUser->isAdmin() && !$currentUser->isMasterAssessor()) {
            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }

        // ApiClient::validateUserCan('create', new Entity());
        $requestData = $request->all();

        try {
            $entityCoordinator = $this->userService->createEntityCoordintator($requestData);
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('entities.creation.coordinator'), $e);
        }
        try {
            $entity = $this->entityService->create($request->all(), $entityCoordinator);

            // Log Full Entity old and new
            $attributes = array_merge($entityCoordinator->getOriginal(), $entity->getOriginal());
            $attributes['name_ar'] = $entity['name:ar'];
            $attributes['name_en'] = $entity['name:en'];

            $attributes['address_ar'] = $entity['address:ar'];
            $attributes['address_en'] = $entity['address:en'];

            $attributes['shortname_ar'] = $entity['shortname:ar'];
            $attributes['shortname_en'] = $entity['shortname:en'];

            $attributes['advisor_id']="";
            $attributes['advisor_first_name']="";
            $attributes['advisor_last_name']="";
            $attributes['advisor_email']="";
            $attributes['sync_status']="";

            $filteredAttributes = Arr::only($attributes, Entity::logColumns());

            activity()
                ->causedBy(auth()->user())
                ->performedOn($entity)
                ->withProperties([
                    'attributes' => $filteredAttributes,
                ])
                ->log('created');

            if (empty($entity)) {
                return ApiClient::respondError(500, __('entities.creation.error'), $entity);
            }
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('entities.creation.error'), $e);
        }

        $action_name = LogType::actions["create_new_entity"];
        // TODO:: add the parameter value in Arabic
        $log_parameters = array(
            array(
                'parameter_name' => LogType::entity_id,
                'parameter_value' => $entity['id'],
            ),
            array(
                'parameter_name' => LogType::entity_name_en,
                'parameter_value' => $entity['name:en'],
            )
        );
        //  $this->logsService->create_logs($action_name, $log_parameters, $currentUser);

        return ApiClient::respondSuccess(__('entities.creation.success'), compact('entity'));
    }



    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response|ResponseFactory
     */
    public function show($id)
    {
        $f = 0;
        // ApiClient::validateUserCan('view', $entity);
        try {
            $entity = $this->entityService->get($id);
        } catch (Exception $e) {
            return ApiClient::respondError('NOTFOUND', __('entities.view.failed'), []);
        }

        return ApiClient::respondSuccess(__('entities.view.success'), compact('entity'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return void
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param App\Http\Requests\API\V1\Entity\UpdateRequest $request
     * @param int $id
     * @return Response|ResponseFactory
     */
    public function update(UpdateEntityRequest $request, $id)
    {
        try {
            $requestData = $request->all();
            $entity = $this->entityService->get($id);
            $entityCoordinator = $entity->entityCoordinator;


            $entity_code = $entity->code;
            //change entity coordinator for this entity if found
            if (isset($request['email']) && isset($request['first_name']) && isset($request['last_name']) && isset($request['id_number'])) {
                //get entity object by entity_id $id
                $oldEntityCoordinator = $entity->entitycoordinator;
                //Email validation except
                if ($oldEntityCoordinator) {
                    $this->validate(
                        $request,
                        [
                            'email' => 'required|unique:users,email,' . $oldEntityCoordinator->id . ",id",
                            'id_number' => [
                                'required',
                                'numeric',
                                new IdNumberRule(),
                                'digits:10',
                                'unique:users,id_number,' . $oldEntityCoordinator->id
                            ]
                        ],
                        [
                            'id_number.numeric' => 'رقم الهوية يجب ان يكون ارقام فقط',
                            'id_number.digits' => 'يجب ادخال رقم الهوية مكون من 10 ارقام',
                            'id_number.required' => 'رقم الهوية إجبارى',
                            'id_number.unique' => 'رقم الهوية مستخدم من قبل',
                        ]
                    );
                } else {
                    $this->validate(
                        $request,
                        [
                            'email' => 'required|email|unique:users',
                            'id_number' => [
                                'required',
                                'numeric',
                                new IdNumberRule(),
                                'digits:10',
                                'unique:users'
                            ]
                        ],
                        [
                            'id_number.numeric' => 'رقم الهوية يجب ان يكون ارقام فقط',
                            'id_number.digits' => 'يجب ادخال رقم الهوية مكون من 10 ارقام',
                            'id_number.required' => 'رقم الهوية إجبارى',
                            'id_number.unique' => 'رقم الهوية مستخدم من قبل',
                        ]
                    );
                }

                $old_coordinator_id = $entity->entity_coordinator_id;
                //change userservice function to be updateEntityCoordinator and takes $entity->entitycoordinator(User) and requestData
                $old_coordinator_attr = ($oldEntityCoordinator) ? $oldEntityCoordinator->getOriginal() : [];
                $entityCoordinator = $this->userService->updateEntityCoordinator($requestData, $oldEntityCoordinator, $id);
                if ($old_coordinator_id == null) {
                    $new_coordinator_attr =$entityCoordinator->getOriginal();
                }else{
                    $new_coordinator_attr = $entityCoordinator->getChanges();
                }
                // ($old_coordinator_id != $old_coordinator_attr['id']) ? $new_coordinator_attr['id'] = $old_coordinator_attr['id'] : '';
            }
            // advisor


            // get entity advisor details
            $oldEntityAdvisor = $entity->advisor;
            $oldAdvisorEmail = $oldEntityAdvisor->email ?? "";
            $old_advisor_id = $entity->advisor_id;
            $old_advisor_attr = [
                "advisor_first_name"=>'',
                "advisor_last_name"=>'',
                "advisor_email"=>'',
                "advisor_id"=>''
            ];
            if ($oldEntityAdvisor) {
                $old_advisor_attr = $oldEntityAdvisor->getOriginal();
            };

            if (isset($requestData['advisor']['email']) && isset($requestData['advisor']['first_name']) && isset($requestData['advisor']['last_name'])) {
                if ($oldEntityAdvisor) {
                    $this->validate($request, [
                        'advisor.email' => 'required|unique:users,email,' . $oldEntityAdvisor->id . ",id"
                    ]);
                } else {
                    $this->validate($request, [
                        'advisor.email' => 'required|email|unique:users,email',
                    ]);
                }
            }
            $new_advisor_attr = [];

            //compare entity advisor with new advisor email
            if (!empty($oldEntityAdvisor) && (empty($requestData['advisor']) || empty($requestData['advisor']['email']) || empty($requestData['advisor']['first_name']) || empty($requestData['advisor']['last_name']))) {
                throw new Exception(trans('entities.advisor.empty'));
            }
            if (!$oldEntityAdvisor && isset($requestData['advisor']['email'])) {
                $this->userService->updateEntityAdvisor($requestData['advisor'], $entity);
                $new_advisor_attr = $requestData['advisor'];
            } elseif (array_key_exists('advisor', $requestData) && $oldAdvisorEmail != $requestData['advisor']['email']) {
                $this->userService->updateUserWithEmail($requestData['advisor'], $entity->advisor);
                $this->userService->updateEntityAdvisor($requestData['advisor'], $entity);
                $new_advisor_attr = $requestData['advisor'];
            } elseif ($oldEntityAdvisor && array_key_exists('advisor', $requestData) && $oldEntityAdvisor->email == $requestData['advisor']['email']) {
                $this->userService->updateUser($requestData['advisor'], $entity->advisor);
                $new_advisor_attr = $requestData['advisor'];
            }
            $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
            $old_entity_attr = $entity::find($id)->getOriginal();
            $old_entity_attr['name_ar'] = $entity::find($id)['name:ar'];
            $old_entity_attr['name_en'] = $entity::find($id)['name:en'];

            $old_entity_attr['address_ar'] = $entity::find($id)['address:ar'];
            $old_entity_attr['address_en'] = $entity::find($id)['address:en'];

            $old_entity_attr['shortname_ar'] = $entity::find($id)['shortname:ar'];
            $old_entity_attr['shortname_en'] = $entity::find($id)['shortname:en'];



            $entity = $this->entityService->edit($requestData, $id, $entityCoordinator, $currentUser);
            if (!$entity->id) {
                return ApiClient::respondError(500, __('entities.edit.failed'), $entity);
            }
            $new_entity_attr = $entity->getChanges();
            if ($entity['name:ar'] != $old_entity_attr['name_ar']) {
                $new_entity_attr['name_ar'] = $entity['name:ar'];
            }
            if ($entity['name:en'] != $old_entity_attr['name_en']) {
                $new_entity_attr['name_en'] = $entity['name:en'];
            }
            if ($entity['address:en'] != $old_entity_attr['address_en']) {
                $new_entity_attr['address_en'] = $entity['address:en'];
            }
            if ($entity['address:ar'] != $old_entity_attr['address_ar']) {
                $new_entity_attr['address_ar'] = $entity['address:ar'];
            }
            if ($entity['shortname:en'] != $old_entity_attr['shortname_en']) {
                $new_entity_attr['shortname_en'] = $entity['shortname:en'];
            }
            if ($entity['shortname:ar'] != $old_entity_attr['shortname_ar']) {
                $new_entity_attr['shortname_ar'] = $entity['shortname:ar'];
            }
            if ($old_coordinator_id != $old_entity_attr['entity_coordinator_id']) {
                $new_entity_attr['entity_coordinator_id'] = $old_entity_attr['entity_coordinator_id'];
                $old_entity_attr['entity_coordinator_id']=($old_coordinator_id != null &&  $old_coordinator_id !='')?$old_coordinator_id:'';
            }
            if ($old_advisor_id != $old_entity_attr['advisor_id']) {
                $new_entity_attr['advisor_id'] = $old_entity_attr['advisor_id'];
                $old_entity_attr['advisor_id']=($old_advisor_id != null && $old_advisor_id!='')?$old_advisor_id:'';
            }


            $old_advisor_attr['advisor_first_name'] = ($old_advisor_attr && isset($old_advisor_attr['first_name'])) ? $old_advisor_attr['first_name'] : '';
            unset($old_advisor_attr['first_name']);
            $new_advisor_attr['advisor_first_name'] = ($new_advisor_attr && isset($new_advisor_attr['first_name'])) ? $new_advisor_attr['first_name'] : '';
            unset($new_advisor_attr['first_name']);
            $old_advisor_attr['advisor_last_name'] =  ($old_advisor_attr && isset($old_advisor_attr['last_name'])) ? $old_advisor_attr['last_name'] : '';
            unset($old_advisor_attr['last_name']);
            $new_advisor_attr['advisor_last_name'] = ($new_advisor_attr && isset($new_advisor_attr['last_name'])) ? $new_advisor_attr['last_name'] : '';
            unset($new_advisor_attr['last_name']);
            $old_advisor_attr['advisor_email'] =  ($old_advisor_attr && isset($old_advisor_attr['email'])) ? $old_advisor_attr['email'] : '';
            unset($old_advisor_attr['email']);
            $new_advisor_attr['advisor_email'] = ($new_advisor_attr && isset($new_advisor_attr['email'])) ? $new_advisor_attr['email'] : '';
            unset($new_advisor_attr['email']);

            if ($old_advisor_attr['advisor_first_name'] == $new_advisor_attr['advisor_first_name']) {
                unset($new_advisor_attr['advisor_first_name']);
            }
            if ($old_advisor_attr['advisor_last_name'] == $new_advisor_attr['advisor_last_name']) {
                unset($new_advisor_attr['advisor_last_name']);
            }
            if ($old_advisor_attr['advisor_email'] == $new_advisor_attr['advisor_email']) {
                unset($new_advisor_attr['advisor_email']);
            }



            // Log Full Entity old and new
            $old_logs = array_merge($old_coordinator_attr, $old_entity_attr, $old_advisor_attr);
            $new_logs = array_merge($new_coordinator_attr, $new_entity_attr, $new_advisor_attr);

            // $filteredOld = Arr::only($attributes, Entity::logColumns());
            $filteredOld = array_intersect_key($old_logs, $new_logs);

            activity()
                ->causedBy(auth()->user())
                ->performedOn($entity)
                ->withProperties([
                    'old' => $filteredOld,
                    'attributes' => $new_logs,
                ])
                ->log('edited');


            $trainings = isset($requestData['trainings']) ? $requestData['trainings'] : [];

            $newTrainings = $this->trainingService->compare($entity->id, $trainings);
            $entity['trainings'] = $trainings;

            //logs: edit entity
            $log_parameters = [

                [
                    'parameter_name' => LogType::entity_id,
                    'parameter_value' => $id,
                ],
                [
                    'parameter_name' => LogType::entity_name_en,
                    'parameter_value' => $entity->translate('en')->name,
                ]
                //,
                //[
                //    'parameter_name'=> LogType::entity_name_ar,
                //    'parameter_value'=> $entity->translate('ar')->name,
                //]
            ];
            $this->logsService->create_logs(LogType::actions["edit_entity"], $log_parameters);

            if ($newTrainings->isNotEmpty()) {
                //logs: create new training
                $this->logsService->create_logs(LogType::actions["create_new_training"], $log_parameters);
            }
            if ($entity_code != $entity->code) {
                //logs: create change entity code logs
                array_push(
                    $log_parameters,
                    [
                        'parameter_name' => LogType::old_entity_code,
                        'parameter_value' => $entity_code
                    ],
                    [
                        'parameter_name' => LogType::new_entity_code,
                        'parameter_value' => $entity->code
                    ]
                );
                $this->logsService->create_logs(LogType::actions["change_entity_code"], $log_parameters);
            }
        } catch (Exception $e) {
            return ApiClient::respondError(400, $e->getMessage(), []);
        }

        return ApiClient::respondSuccess(__('entities.edit.success'), compact('entity'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response|ResponseFactory
     */
    public function destroy($id)
    {

        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
        if (!$currentUser->isAdmin() && !$currentUser->isEntityCoordinator()) {

            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }

        try {
            $entity = $this->entityService->get($id);
            //ApiClient::validateUserCan('delete', $entity);
            $entity_name_en = $entity['translations'][0]['name'];
            //            $entity_name_ar = $entity['translations'][0]['name'];
            $isDeleted = $this->entityService->softDelete($id);
            if ($isDeleted) {
                $action_name = LogType::actions["delete_entity"];
                $log_parameters = array(
                    array(
                        'parameter_name' => LogType::entity_id,
                        'parameter_value' => $id,
                    ),
                    array(
                        'parameter_name' => LogType::entity_name_en,
                        'parameter_value' => $entity_name_en,

                    )
                    //                        ,array(
                    //                        'parameter_name'=> LogType::entity_name_ar,
                    //                        'parameter_value'=> $entity_name_ar,
                    //                        )
                );
                $this->logsService->create_logs($action_name, $log_parameters);
                return ApiClient::respondSuccess(__('entities.delete.success'), []);
            }
        } catch (Exception $e) {
            return ApiClient::respondError(500, __('entities.delete.failed'), $e->getMessage());
        }
    }
}
