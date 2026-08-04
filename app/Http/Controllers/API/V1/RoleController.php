<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\RoleService;
use App\Helpers\API\Client as ApiClient;
use Auth;

class RoleController extends Controller
{
    public $roleService;
    
    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
//        $user = Auth('api')->user();
        $user = User::find(auth("api")->user()->getAuthIdentifier());
        $roles = $this->roleService->all($user);
        return ApiClient::respondSuccess('Roles user can add', compact('roles'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function getRolesFilters()
    {
//        $user = Auth('api')->user();
        $user = User::find(auth("api")->user()->getAuthIdentifier());
        $roles = $this->roleService->getRolesFilters($user);
        return ApiClient::respondSuccess('Roles user can filter with', compact('roles'));
    }

}
