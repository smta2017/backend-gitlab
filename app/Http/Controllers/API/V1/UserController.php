<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\Entity;
use App\Enums\Role;
use App\Helpers\APIHelper as Api;
use App\Rules\IdNumberRule;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\UserService;
use App\Services\EntityService;
use App\Entities\User;
use App\Http\Requests\API\V1\User\CreateRequest;
use App\Helpers\API\Client as ApiClient;
use App\Services\LogsService;
use App\Services\CampaignService;
use  App\Enums\LogType;
use App\Http\Requests\API\V1\User\UpdateRequest;
use App\Http\Resources\UserForAdminResource;
use App\Notifications\RevokeUser;
use App\Notifications\RestoreUser;
use Log;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Resources\UserResource;

class UserController extends Controller
{
    public $userService;
    public $logsService;
    public $campaignService;
    public $entityService;

    public function __construct(UserService $userService, LogsService $logsService, CampaignService $campaignService, EntityService $entityService)
    {
        $this->userService = $userService;
        $this->logsService = $logsService;
        $this->campaignService = $campaignService;
        $this->entityService = $entityService;

        $this->middleware('is_admin')->only(['destroy', 'activateUser']);
    }

    /**
     * Display a listing of the resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // ApiClient::validateUserCan('view_all', new User());
        try {
            $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
            $users = $this->userService->all($request->all(), $currentUser);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, trans('users.listing.failed'), $e->getMessage());
        }

        if (!$currentUser->isAdmin()) {
            if (method_exists($users, 'getCollection')) {
                $users->setCollection($users->getCollection()->mapInto(UserResource::class));
            } else {
                $users = UserResource::collection($users);
            }
        }
        return ApiClient::respondSuccess(trans('users.listing.success'), compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  App\Http\Requests\Web\User\CreateRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(CreateRequest $request)
    {
        // if user role is entity coordinator, then user can create entity user
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());

        if ($currentUser->isMasterAssessor()) {
            $requestData['role_id'] = Role::ASSESSOR;
        }
        
       
        //ApiClient::validateUserCan('create', new User());
        try {
            $requestData = $request->all();

            if ($currentUser->isEntityCoordinator()) {
                $requestData['role_id'] = Role::ENTITY_USER;
            }

            $requestData['added_by'] = $currentUser->id;
            $user = $this->userService->create($requestData);
        } catch (\Exception $e) {
            return ApiClient::respondError(500, trans('users.creation.failed'), $e);
        }

        //invite user log
        $log_parameters = [
            [
                'parameter_name' => LogType::user_id,
                'parameter_value' => $user->id,
            ],
            [
                'parameter_name' => LogType::user_name,
                'parameter_value' => $user->first_name . (' ') .  $user->last_name,
            ],
            [
                'parameter_name' => LogType::user_email,
                'parameter_value' => $user->email,
            ],
            [
                'parameter_name' => LogType::role_id,
                'parameter_value' => $requestData['role_id'],
            ],
            [
                'parameter_name' => LogType::role_name_en,
                'parameter_value' => $user->role->translate('en')->name,
            ],
            [
                'parameter_name' => LogType::role_name_ar,
                'parameter_value' => $user->role->translate('ar')->name,
            ]
        ];
        $this->logsService->create_logs(LogType::actions["invite_new_user"], $log_parameters);

        //if user is advisor save another log for assign entities to this advisor
        if ($user->role_id == Role::ADVISOR || $user->role_id == Role::QUALITY || $user->role_id == Role::EXECUTIVE_MANAGER) {
            $log_parameters = [
                [
                    'parameter_name' => LogType::user_name,
                    'parameter_value' => $user->first_name . " " . $user->last_name,
                ],
            ];
            if (!empty($requestData['entities'])) {
                $entity_name_ar = [];
                $entity_name_en = [];

                foreach ($requestData['entities'] as $entity_id) {
                    $entity = Entity::find($entity_id);
                    $entity->update(['advisor_id' => $user->id]);

                    // $entity_name_ar[] = $entity->translate('ar')->name;
                    // $entity_name_en[] = $entity->translate('en')->name;

                    $log_parameters[] = [
                        'parameter_name' => LogType::entity_id,
                        'parameter_value' => $entity_id
                    ];
                }

                array_push(
                    $log_parameters,
                    [
                        'parameter_name' => LogType::entity_name_ar,
                        'parameter_value' => implode(' , ', $entity_name_ar),
                    ],
                    [
                        'parameter_name' => LogType::entity_name_en,
                        'parameter_value' => implode(' , ', $entity_name_en),
                    ]
                );

                $action_name = LogType::actions["assign_entity_advisor"];
                // $this->logsService->create_logs($action_name ,$log_parameters);
            }
        }

        $user = new UserResource($user);
        return ApiClient::respondSuccess(trans('users.creation.success'), compact('user'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $user = $this->userService->get($id);
            $currentUser = User::find(auth("api")->user()->getAuthIdentifier());
            if (!$currentUser->isAdmin()) {
                $user = new UserResource($user);
            }else{
                $user = new UserForAdminResource($user);
            }
        } catch (\Exception $e) {
            return ApiClient::respondError(500, trans('users.listing.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(trans('users.listing.success'), compact('user'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateRequest $request, $id)
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());

        if (!$currentUser->isAdmin()) {
            $request->offsetUnset('role_id');
        }
        $user = $this->userService->update($id, $request->all());
        $user = new UserResource($user);
        return ApiClient::respondSuccess(trans('users.activated.success'), compact('user'));
    }

    /**
     * Get campaigns user is Assigned to.
     * @param  User $user
     * @return \Illuminate\Http\Response
     */
    public function getUserCampaigns(User $user)
    {
        try {
            $campaigns = $this->userService->getUserCampaigns($user);
        } catch (\Exception $e) {
            return ApiClient::respondError($e->getCode(), trans('users.campaigns.failed'), $e->getMessage());
        }
        return ApiClient::respondSuccess(trans('users.campaigns.success'), compact('campaigns'));
    }

    /**
     * Revoke user
     * @param User $user
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
     */
    public function destroy(User $user)
    {
        try {
            /*  if($user->role_id == Role::SYSTEM_ADMIN){
                throw new \Exception(trans('users.revoke.errors.SA'), 400);
            }
            elseif($user->role_id == Role::ENTITY_COORDINATOR){
                throw new \Exception(trans('users.revoke.errors.EC'), 400);
            }

            if($user->id == auth('api')->user()->id){
                throw new \Exception(trans('users.revoke.errors.current'), 400);
            }*/


            $params = [
                "filters" =>
                [
                    [
                        'field' => 'status',
                        'value' => 1,
                        'operator' => '=',
                    ]
                ]
            ];
            //  $assignedCampaignsCount = $this->campaignService->all($params , $user)->count();

            //error_log("sfasfasfaf".$assignedCampaignsCount);
            // if(!$assignedCampaignsCount || $user->role_id == Role::MASTER_ASSESSOR){

            $this->userService->deactivateEmail($user);
            $this->userService->softDelete($user->id);
            $user->notify(new RevokeUser());

            if ($user->isAdvisor()) {
                $this->entityService->deleteEntityAdvisor($user);
            }

            if ($user->role_id == Role::ENTITY_COORDINATOR && property_exists($user, 'entity')) {
                $this->entityService->deleteEntityCoordinator($user->entity->id);
            }
            // } else {
            //   throw new \Exception(trans('users.revoke.errors.assigned'), 400);
            //}
        } catch (\Exception $e) {
            throw new \Exception(trans('users.revoke.failed'), 500);
        }
        return  ApiClient::respondSuccess(trans('users.revoke.success'));
    }

    public function activateUser($id)
    {
        try {
            //restore user
            $this->userService->restorUser($id);
            // get user
            $user = $this->userService->get($id);
            //activate user email
            $user = $this->userService->activateEmail($user);
            //send email to user
            $user->notify(new RestoreUser());
        } catch (\Exception $e) {
            return ApiClient::respondError(400, trans('users.activated.failed'), $e->getMessage());
        }
        $user = new UserResource($user);
        return ApiClient::respondSuccess(trans('users.activated.success'), compact('user'));
    }

    /**
     * @param $userId
     * @param Request $request
     * @return ResponseFactory|Response
     */
    public function updateUserIdNumber(Request $request)
    {

        $user = auth("api")->user();

        $credentials = request(['id_number']);
        $validator = $this->getValidationFactory()->make(
            $credentials,
            ['id_number' => [
                'required',
                'numeric',
                new IdNumberRule(),
                'unique:users,id_number,' . $user->id,
                'digits:10'
            ]],
            [
                'id_number.numeric' => 'رقم الهوية يجب ان يكون ارقام فقط',
                'id_number.digits' => 'يجب ادخال رقم الهوية مكون من 10 ارقام',
                'id_number.required' => 'رقم الهوية إجبارى',
                'id_number.unique' => 'رقم الهوية مستخدم من قبل',
            ]
        );

        if ($validator->fails()) {
            return ApiClient::respondError(400, $validator->messages()->all());
        } else {
            $idNumber = $request->all()["id_number"];
            // auth("api")->attempt($credentials);
            if ($user) {
                $this->userService->updateUserIdNumber($user->id, $idNumber);
                return  ApiClient::respondSuccess(trans('users.updateUserIdNumber.success'));
            }
            return  ApiClient::respondError(500, trans('users.updateUserIdNumber.failed'));
        }
    }


    public function contactUs(Request $request)
    {
        $validator = $this->getValidationFactory()->make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return ApiClient::respondError(400, $validator->messages()->all());
        }

        $te = $request->all();
        $this->userService->sendContactUsEmail($request->all());
        return ApiClient::respondSuccess('success');
    }
}
