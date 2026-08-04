<?php

namespace App\Http\Middleware;

use App\Helpers\API\Client as ApiClient;
use App\Entities\User;
use Closure;
use Illuminate\Http\Request;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $currentUser = User::find(auth("api")->user()->getAuthIdentifier());

        if (!$currentUser || !$currentUser->isAdmin()) {
            return ApiClient::respondError('UNAUTHORIZED', trans('auth.notauthorized'));
        }

        return $next($request);
    }
}
