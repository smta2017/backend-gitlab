<?php

namespace App\Helpers;

class APIHelper
{

	/**
	 * @param int $statusCode status code
	 * @param string $message Optional error message or message on success
	 * @param string | array $data Optional data
	 * @param array $extraHeaders
	 * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
	 */
	public static function api_output($statusCode, $message = "", $data = "", $extraHeaders = [])
	{
		$data = ($data instanceof Illuminate\Database\Eloquent\Model) ? $data->toArray() : $data;

		$response = [
			"status" => $statusCode,
			"message" => $message,
			"data" => $data
		];

		return response()->json($response,$statusCode,$extraHeaders);
	}

	/**
	 * @param string $message Optional error message or message on success
	 * @param string | array $data Optional data
	 * @param array $extraHeaders
	 * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
	 */
	public static function api_success($message = "", $data = "", $extraHeaders = [])
	{
		return self::api_output(200,$message,$data,$extraHeaders);
	}

	/**
	 * @param string $message Optional error message or message on success
	 * @param string | array $data Optional data
	 * @param array $extraHeaders
	 * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
	 */
	public static function api_error($errorCode=0,$message = "", $data = "", $extraHeaders = [])
	{
		switch ($errorCode){
			case 'UNAUTHORIZED':
				$statusCode = 401;
				break;
			case 'NOTFOUND':
				$statusCode = 404;
				break;
			case 'NOTVALIDTOKEN':
				$statusCode = 300;
				break;
			default:
				$statusCode = 400;
				break;
		}
		return self::api_output($statusCode,$message,$data,$extraHeaders);
	}


}