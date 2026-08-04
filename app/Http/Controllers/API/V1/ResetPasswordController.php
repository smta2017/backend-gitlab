<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Requests\API\V1\User\ResetPasswordRequest;
use App\Http\Requests\API\V1\User\ValidateTokenRequest;
use App\Services\UserService;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use  App\Enums\LogType;
use App\Services\LogsService;
use App\Helpers\ApiHelper as Api;
use Log;

class ResetPasswordController extends Controller
{
	use ResetsPasswords;

	public function __construct(UserService $userService , LogsService $logsService) {

		$this->userService = $userService;
		$this->logsService = $logsService;
	}

	/**
	 * Reset the given user's password.
	 *
	 * @param  \Illuminate\Http\Request  $request
	 * @return \Illuminate\Http\Response
	 */
	public function reset(ResetPasswordRequest $request)
	{
		
		//get user old password
		$user = $this->userService->getUserByEmail($request->input('email'))->first();
		if(Hash::check($request->input('password'), $user->password)){
			$response = 'passwords.oldpassword';
		}else{
			// Here we will attempt to reset the user's password. If it is successful we
			// will update the password on an actual user model and persist it to the
			// database. Otherwise we will parse the error and return the response.
			$response = $this->broker()->reset(
				$this->credentials($request), function ($user, $password) {
					$this->resetPassword($user, $password);
				}
			);
		}
		if(!empty($user->last_login)){
			$action_name = LogType::actions["change_password"];
		}else{
			$action_name = LogType::actions["active_email"];
		}
		
		$this->logsService->create_logs($action_name , $para = [], $user);
		if ($request->wantsJson()) {
			if ($response == Password::PASSWORD_RESET) {
				//success
				return Api::api_success(trans('passwords.reset'));
			} else {
				return Api::api_error(0,trans($response));
			}
		}

	}

    /**
     * Check if this token is valid in reset password page
     * @param ValidateTokenRequest $request
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
     */
    public function checkToken(ValidateTokenRequest $request){
		$requestData = $request->only(['token', 'email']);
		$token = $request['token'];
		$email = $request['email'];

		$user = $this->userService->getUserByEmail($email)->first();

		$valid = $this->broker()->getRepository()->exists($user, $token);
		if($valid){
			return Api::api_success(trans('passwords.validtoken'));
		}else{
			return Api::api_error(400,trans('passwords.token'));
		}
	}
}
