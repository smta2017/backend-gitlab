<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use App\Helpers\API\Client as ApiClient;

class CheckOneToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
	/*
    	$currentUser = auth('api')->user();
    	if($currentUser->last_token != auth('api')->parser()->parseToken()){
		    return ApiClient::respondError(401, 'You are loggedin through another browser, try logging in again!');
	    }
	*/
    	/*
    	if($currentUser->role_id == Role::ENTITY_COORDINATOR || $currentUser->role_id == Role::ENTITY_USER){
            return ApiClient::respondError(401, 'Under Maintenance');
        }*/
        return $next($request);
    }
}
