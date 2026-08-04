<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Entities\User;
use App\Notifications\ResetPassword;
use App\Notifications\ResetPasswordFromAdmin;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use App\Helpers\ApiHelper as Api;


class ForgotPasswordController extends Controller
{
	/*
	|--------------------------------------------------------------------------
	| Password Reset Controller
	|--------------------------------------------------------------------------
	|
	| This controller is responsible for handling password reset emails and
	| includes a trait which assists in sending these notifications from
	| your application to your users. Feel free to explore this trait.
	|
	 */

	use SendsPasswordResetEmails;

	/**
	 * Create a new controller instance.
	 *
	 * @return void
	 */
	public function __construct()
	{
        $this->middleware('guest');
	}

	/**
	 * Send a reset link to the given user.
	 *
	 * @param  \Illuminate\Http\Request  $request
	 * @return \Illuminate\Http\Response
	 */
	public function getResetToken(Request $request)
	{
		$validator = $this->getValidationFactory()->make($request->all(), ['email' => 'required|email']);
		if ($validator->fails()) {
			return Api::api_error(0,$validator->messages());
		}else{
			//process the request
			if ($request->wantsJson()) {

				$user = User::where('email', $request->input('email'))->first();
				if (!$user) {
					return Api::api_error("NOTFOUND",__('passwords.user'));
				}

				$token = $this->broker()->createToken($user);

				//send the email

				$type = $request->input('type',0);
				if($type == 1){
					$user->notify(new ResetPasswordFromAdmin($token));
				}else{
					$user->notify(new ResetPassword($token));
				}

				return Api::api_success(__('passwords.sent'));
			}else{
				die("Please add to header the combination (Accept) => (application/json)");
			}
		}

	}


}
