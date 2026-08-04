<?php

namespace App\Http\Controllers\API\V1;

use App\Entities\User;
use App\Enums\LogType;
use App\Helpers\ApiHelper as Api;
use App\Http\Controllers\Controller;
use App\Notifications\OTPSentOnEmail;
use App\Services\LogsService;
use DB;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Log;
use Mail;
use Spatie\FlareClient\Api as FlareClient;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Set how many failed logins are allowed before being locked out.
     */
    public $maxAttempts = 3;

    /**
     * Set how many seconds a lockout will last.
     */
    public $decayMinutes = 15;

    public const OTP_VALID  = 60;




    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct(LogsService $logsService)
    {
        $this->middleware('auth:api', ['except' => ['login', 'refresh']]);
        $this->logsService = $logsService;
    }


    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {

        $credentials = request(['email', 'password', 'otp_code']);

        if (isset($credentials['otp_code'])) {

            $validator = $this->getValidationFactory()->make($credentials, ['email' => 'required|email', 'password' => 'required', 'otp_code' => 'required']);
            if ($validator->fails()) {
                return Api::api_error(0, $validator->messages()->all());
            } else {

                /*if ($this->hasTooManyLoginAttempts($request)) {

                   $this->fireLockoutEvent($request);

                    return Api::api_error(429, trans('auth.throttle'));
                }
                */

                /*
                if (! $token = auth("api")->attempt($credentials)) {
                    $this->incrementLoginAttempts($request);
                    return Api::api_error("UNAUTHORIZED",__('auth.failed'));
                }

                  $this->clearLoginAttempts($request);
                  */

                auth("api")->attempt($credentials);

                $user = auth("api")->user();
                if ($user) {
                    $otp_timestamp = $user->otp_expire_time;

                    // Check If Expired
                    $validTill = strtotime($otp_timestamp) + (self::OTP_VALID * 60);
                    if (strtotime("now") > $validTill) {
                        return Api::api_error("UNAUTHORIZED", __('OTP has benn expired. Please regenerate the new otp.'));
                    }

                    if (!$token = auth("api")->attempt($credentials)) {
                        //$this->incrementLoginAttempts($request);
                        return Api::api_error("UNAUTHORIZED", __('auth.failed'));
                    }

                    return $this->respondWithToken($token);
                } else {
                    return Api::api_error("UNAUTHORIZED", __('auth.failed'));
                }
            }
        } //if closure


        else {
            $validator = $this->getValidationFactory()->make($credentials, ['email' => 'required|email']);
            if ($validator->fails()) {
                return Api::api_error(0, $validator->messages()->all());
            } else {
                //                dd(auth("api"));
                auth("api")->attempt($credentials);
                $user = auth("api")->user();

                if ($user) {
                    $otp = (env("OTP_LOGIN") == '') ? rand(100000, 999999) : env("OTP_LOGIN");
                    $userId = auth("api")->user()->id;
                    $otp_expire_time = date("Y-m-d H:i:s");

                    DB::table('users')->where('id', $userId)->update(array('otp_code' => $otp, 'otp_expire_time' => $otp_expire_time));

                    $user = User::where('email', $credentials['email'])->first();
                    $token = app('auth.password.broker')->createToken($user);
                    (env("OTP_LOGIN") == '') ? $user->notify(new OTPSentOnEmail($token)) : '';

                    return Api::api_success(__(" We have sent an OTP code to you email id. Please check your email."));
                } else {
                    return Api::api_error("UNAUTHORIZED", __('auth.failed'));
                }
            }
        }
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        return Api::api_success(__("auth.details"), auth("api")->user());
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        $action_name = LogType::actions["user_logged_out"];
        $this->logsService->create_logs($action_name);
        auth("api")->logout();
        return Api::api_success(__('auth.logout.success'));
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        try {
            return $this->respondWithToken(auth("api")->refresh());
        } catch (\Exception $e) {
            return Api::api_error(500, $e->getMessage());
        }
        //
    }

    /**
     * Get the token array structure.
     *
     * @param string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token)
    {
        $user = auth("api")->user();
        if ($user) {
            $user->last_login = date("Y-m-d H:i:s");
            $user->last_token = $token;
            $user->save();
        }
        $action_name = LogType::actions["user_logged_in"];
        $this->logsService->create_logs($action_name);

        return Api::api_success(__('auth.login.success'), [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_at' => date("Y-m-d H:i:s", strtotime("+" . (auth("api")->factory()->getTTL()) . " minutes", time())),
            'user_details' => $user
        ]);
    }
}
