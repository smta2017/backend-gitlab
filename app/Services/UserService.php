<?php

namespace App\Services;

use App\Entities\Entity;
use App\Notifications\InviteUser;
use App\Notifications\SADeassignEA;
use App\Notifications\SAassignEA;
use App\Repositories\EntityUserRepository;
use App\Factories\UserFactoryInterface;
use App\Notifications\SAUpdateECEmail;
use App\Helpers\DataHelper;
use App\Entities\User;
use App\Repositories\EntityRepository;
use App\Repositories\UserRepository;
use App\Enums\Role;
use App\Enums\LogType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail as FacadesMail;
use Illuminate\Support\Facades\Log;
use App\Support\Sanitizers\Purifier;

class UserService
{
    public $userFactory;
    public $entities;
    public $users;
    public $entityUsers;
    public $logsService;

    public function __construct(UserFactoryInterface $userFactory, EntityRepository $entities, UserRepository $users, EntityUserRepository $entityUsers, LogsService $logsService)
    {
        $this->userFactory = $userFactory;
        $this->entities = $entities;
        $this->users = $users;
        $this->entityUsers = $entityUsers;
        $this->logsService = $logsService;
    }

    /**
     * Get list of all users
     * @param  array  $params Extra options or filters params
     * @return \Illuminate\Database\Eloquent\Collection   Collection of users
     */
    public function all(array $params, User $currentUser = null)
    {
        $perPage = $params['per_page'] ?? 10;
        $paginate = $params['paginate'] ?? true;
        $filters = $params['filters'] ?? [];
        $search = $params['search'] ?? '';
        $created_at_from = $params['created_at_from'] ?? '';
        $created_at_to = $params['created_at_to'] ?? '';
        $last_login_from = $params['last_login_from'] ?? '';
        $last_login_to = $params['last_login_to'] ?? '';
        $role_id = $params['role_id'] ?? '';
        $active = $params['active'] ?? 0;
        $sortBy = $params['sort_by'] ?? 'id';
        $sort = $params['sort'] ?? 'desc';

        if ($currentUser->role_id == Role::ENTITY_COORDINATOR) {
            $query = $currentUser->entityUser();
        } else {
            if ($active) {
                $query = $this->users->withTrashed()->authorize();
            } else {
                $query = $this->users->withTrashed()->authorize();
            }
        }
        $query = $query->with(['role']);
        if (!empty($filters)) {
            $query = $query->filter($filters);
        }

        if (!empty($created_at_from)) {
            $query =  $query->whereDate('created_at', ">=", $created_at_from);
        }

        if (!empty($created_at_to)) {
            $query =  $query->whereDate('created_at', "<=", $created_at_to);
        }

        if (!empty($last_login_from)) {
            $query =  $query->whereDate('last_login', ">=", $last_login_from);
        }

        if (!empty($last_login_to)) {
            $query =  $query->whereDate('last_login', "<=", $last_login_to);
        }


        if (!empty($role_id)) {
            $query = $query->where('role_id', $role_id);
        }

        if (!empty($search)) {
            $query
                ->where('first_name', 'Like', "%{$search}%")
                ->orWhere('last_name', 'Like', "%{$search}%")
                ->orWhere('email', 'Like', "%{$search}%");
        }

        if (!empty($sortBy) && !empty($sort)) {
            $query = $query->OrderBy($sortBy, $sort);
        }

        if ((is_string($paginate) && $paginate == "true") || (is_bool($paginate) && $paginate == true)) {
            $collection = $query->paginate($perPage);
        } else {
            $collection = $query->all();
        }

        return $collection;
    }
    public function get($id)
    {

        return $this->users->find($id);
    }
    public function create(array $attributes): User
    {
        $role = (int)$attributes['role_id'];
        switch ($role) {
            case Role::ADVISOR:
            case Role::EXECUTIVE_MANAGER:
            case Role::QUALITY:
                $user = $this->createAdvisor($attributes);
                break;
            case Role::ENTITY_USER:
                $user = $this->createEntityUser($attributes);
                break;
            default:
                $user = $this->createUser($attributes);
                break;
        }

        return $user;
    }


    public function createUser(array $attributes): User
    {
        $user = new User();
        $userArgs = DataHelper::filterArrayWithKeys($attributes, $user->getFillable());
        if (!isset($userArgs['password'])) {
            $userArgs['password'] = str_random(8);
        }
        try {
            $user = $this->userFactory->create($userArgs);
            $this->sendWelcomeEmail($user);
        } catch (\Exception $e) {
            Log::error($e);
        }
        return $user;
    }

    public function createAdvisor(array $attributes): User
    {
        $attributes['role_id'] = $attributes['role_id'] ?? Role::ADVISOR;
        $user = $this->createUser($attributes);

        if (isset($attributes['entities'])) {
            $this->entities->assignAdvisorToEntities($user->id, $attributes['entities']);
        }

        return $user;
    }

    public function createEntityUser(array $attributes): User
    {
        $entityCoordinator = User::find($attributes['added_by']);
        $entity = $entityCoordinator->entity;
        if ($entity) {
            $user = $this->createUser($attributes);
            $this->entityUsers->assignUserEntity($user, $entity);
            return $user;
        } else {
            throw new \Exception(trans('users.noentity'));
        }
    }


    public function createEntityCoordintator(array $attributes): User
    {
        $attributes['role_id'] = Role::ENTITY_COORDINATOR;
        $user = $this->createUser($attributes);
        return $user;
    }

    public function sendWelcomeEmail($user)
    {
        // Generate a new reset password token
        $token = app('auth.password.broker')->createToken($user);
        // Send email
        $user->notify(new InviteUser($token));
    }



    public function softDelete(int $id)
    {
        $this->users->delete($id);
    }


    /**
     * Get campaigns user is Assigned to.
     * @param  User $user
     * @return \Illuminate\Http\Response
     */
    public function getUserCampaigns(User $user)
    {
        $campaigns = $user->campaigns()->with('assessment', 'entities')->withCount('entities')->get();
        $finalCampaigns = [];
        foreach ($campaigns as $key => $campaign) {
            if (in_array($campaign->id, $finalCampaigns)) {
                $campaigns->forget($key);
            } else {
                $finalCampaigns[] = $campaign->id;
            }
        }

        return $campaigns;
    }

    public function getUserByEmail($email)
    {
        return $this->users->findByField('email', $email);
    }

    //update EC Details from update entity profile

    /**
     * @param $requestData
     * @param $oldUser
     * @param $entity_id
     * @return User|mixed|null
     */
    public function updateEntityCoordinator($requestData, $oldUser, $entity_id): mixed
    {
        $returnedUser = $oldUser;

        $updated_info = [];
        $action_name = '';

        $currentUserId = $oldUser->id ?? '';
        $currentUserFirstName = $oldUser->first_name ?? '';
        $currentUserLastName = $oldUser->last_name ?? '';
        $currentUserEmail = $oldUser->email ?? '';
        $currentIdNumber = $oldUser->id_number ?? '';

        $newFirstName = $requestData['first_name'];
        $newLastName = $requestData['last_name'];
        $newEmail = $requestData['email'];
        $newIdNumber = $requestData['id_number'];

        // compare between existing EC Details and the new one
        if ($currentUserFirstName != $newFirstName) {
            $updated_info['first_name'] = $newFirstName;
        }
        if ($currentUserLastName != $newLastName) {
            $updated_info['last_name'] = $newLastName;
        }
        if ($currentIdNumber != $newIdNumber) {
            $updated_info['id_number'] = $newIdNumber;
        }
        if ($currentUserEmail != $newEmail) {
            $updated_info['email'] = $newEmail;
            $updated_info['password'] = 'password';
        }

        if ((!empty($updated_info)) && $oldUser) {

            $user = $this->users->update($updated_info, $currentUserId);
            if (array_key_exists('email', $updated_info)) {

                $oldUser->notify(new SAUpdateECEmail);
                $this->sendWelcomeEmail($user);
                $action_name = LogType::actions["change_EC_email"];
            }
            $returnedUser =  $user;
        } elseif (!$oldUser) {

            $updated_info['role_id'] = Role::ENTITY_COORDINATOR;
            $user = $this->create($updated_info);
            $this->entities->assignEntityCoordinator($user->id, $entity_id);

            $action_name = LogType::actions["invite_new_user"];
            $returnedUser =  $user;
        }
        $log_parameters = [
            [
                'parameter_name' => LogType::old_user_email,
                'parameter_value' => $currentUserEmail ?? '',
            ],
            [
                'parameter_name' => LogType::new_user_email,
                'parameter_value' => $newEmail,
            ],
            [
                'parameter_name' => LogType::entity_id,
                'parameter_value' => $entity_id,
            ],
            [
                'parameter_name' => LogType::entity_name_ar,
                'parameter_value' => $requestData['name:ar'],
            ],
            [
                'parameter_name' => LogType::entity_name_en,
                'parameter_value' => $requestData['name:en'],
            ],
        ];
        if ($action_name) {
            $this->logsService->create_logs($action_name, $log_parameters);
        }
        return $returnedUser;
    }
    public function updateEntityAdvisor($advisorData,  $entity)
    {

        $oldAdvisor = $entity->advisor;

        error_log("oldAdvisor " . json_encode($oldAdvisor));
        error_log("newAdvisor " . json_encode($advisorData));

        $candidateUser = $this->getUserByEmail($advisorData['email'])->first();
        if ($candidateUser) {
            if ($candidateUser->role_id == Role::ADVISOR) {
                $this->entities->deassignAdvisorFromEntities($entity->id);
                if ($oldAdvisor) {
                    $this->entities->deassignAdvisorFromEntities($entity->id);
                    $oldAdvisor->notify((new SADeassignEA($entity)));
                }
                $this->entities->assignAdvisorToEntities($candidateUser->id, [$entity->id]);
                $candidateUser->notify((new SAassignEA($entity)));
                $action_name = LogType::actions["change_EA_email"];
            } else {
                throw new \Exception(trans('users.assignAdvisor.notAdvisor'), 400);
            }
        } else {
            $this->entities->deassignAdvisorFromEntities($entity->id);
            $action_name = LogType::actions["delete_EA_email"];
            if ($oldAdvisor) {
                $oldAdvisor->notify((new SADeassignEA($entity)));
            }
            if (isset($advisorData['email'])) {
                $advisorData['entities'] = [$entity->id];
                $this->createAdvisor($advisorData);
                $action_name = LogType::actions["change_EA_email"];
            }
        }

        $log_parameters = [
            [
                'parameter_name' => LogType::old_user_email,
                'parameter_value' => $oldAdvisor->email ?? "",
            ],
            [
                'parameter_name' => LogType::new_user_email,
                'parameter_value' => $advisorData['email'] ?? "",
            ],
            [
                'parameter_name' => LogType::entity_id,
                'parameter_value' => $entity->id,
            ],
            [
                'parameter_name' => LogType::entity_name_ar,
                'parameter_value' => $entity->translate('ar')->name,
            ],
            [
                'parameter_name' => LogType::entity_name_en,
                'parameter_value' => $entity->translate('en')->name,
            ],
        ];
        $this->logsService->create_logs($action_name, $log_parameters);
        //     }

        // }

    }

    public function update($id, $data)
    {
        // $data['added_by'] = Auth::user()->id;
         if (isset($data['entities'])) {
            $this->entities->assignAdvisorToEntities($id, $data['entities']);
        }
        return $this->users->update($data, $id);
    }

    public function updateUser($newAdvisor, $entityAdvisor)
    {

        $updatedInfo = [];
        if ($newAdvisor['first_name'] != $entityAdvisor['first_name']) {
            $updatedInfo['first_name'] = $newAdvisor['first_name'];
        }
        if ($newAdvisor['last_name'] != $entityAdvisor['last_name']) {
            $updatedInfo['last_name'] = $newAdvisor['last_name'];
        }
        if (!empty($updatedInfo)) {
            $this->users->update($updatedInfo, $entityAdvisor->id);
        }
    }

    public function updateUserWithEmail($newAdvisor, $entityAdvisor)
    {

        $updatedInfo = [];
        if ($newAdvisor['first_name'] != $entityAdvisor['first_name']) {
            $updatedInfo['first_name'] = $newAdvisor['first_name'];
        }
        if ($newAdvisor['last_name'] != $entityAdvisor['last_name']) {
            $updatedInfo['last_name'] = $newAdvisor['last_name'];
        }
        if ($newAdvisor['email'] != $entityAdvisor['email']) {
            $updatedInfo['email'] = $newAdvisor['email'];
        }
        if (!empty($updatedInfo)) {
            $this->users->update($updatedInfo, $entityAdvisor->id);
        }
    }




    #restore soft deleted user
    public function restorUser(int $id)
    {
        return $this->users->withTrashed()->find($id)->restore();
    }

    public function deactivateEmail(User $user)
    {
        $change_email['email'] = ($user->email) . '_deleted_' . time();
        error_log($change_email['email']);
        if (!empty($user->id_number)) {
            $change_email['id_number'] = null;
        }
        return $this->users->update($change_email, $user->id);
    }

    public function updateUserIdNumber($userId, $userIdNumber)
    {
        $data['id_number'] = $userIdNumber;
        error_log($userId);
        $this->users->update($data, $userId);
    }



    public function activateEmail(User $user)
    {
        $change_email['email'] = explode("_deleted", $user->email)[0];
        if (!empty($user->id_number)) {
            $change_email['id_number'] = null;
        }
        return $this->users->update($change_email, $user->id);
    }

    public function sendContactUsEmail(array $data)
    {
        FacadesMail::send('emails.contact_us', ['data' => $data], function ($message) use ($data) {
            $message->to(config('mail.contact_us_recipient')) // Recipient email from config
                ->subject('Contact Us Message from ' . $data['name']);
        });
    }
}
