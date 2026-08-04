<?php

namespace App\Helpers\API;

use mysql_xdevapi\Exception;

class Client
{

    public static function validateClientInputs($clientId, $clientSecret)
    {
        $client = self::getActiveClient();

        return ($client != null)
               && (!empty($clientId))
               && (!empty($clientSecret))
               && ($clientId == $client->id)
               && ($clientSecret == $client->secret);
    }

    public static function getActiveClient()
    {
        $clientId = config('auth.client_id');
        $clientSecret = config('auth.client_secret');

        return (object) [
            'id' => $clientId,
            'secret' => $clientSecret
        ];
    }

    /**
     * @param int $statusCode status code
     * @param string $message Optional error message or message on success
     * @param string | array $data Optional data
     * @param array $extraHeaders
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
     */
    public static function respond($statusCode, $message = "", $data = [], $extraHeaders = [])
    {
        $data = ($data instanceof Illuminate\Database\Eloquent\Model) ? $data->toArray() : $data;

        $response = [
            "status" => $statusCode,
            "message" => $message,
            "data" => $data
        ];

        return response()->json($response, $statusCode, $extraHeaders, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param string $message Optional error message or message on success
     * @param string | array $data Optional data
     * @param array $extraHeaders
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
     */
    public static function respondSuccess($message = "", $data = "", $extraHeaders = [])
    {
        return self::respond(200, $message, $data, $extraHeaders);
    }

    /**
     * @param string $message Optional error message or message on success
     * @param string | array $data Optional data
     * @param array $extraHeaders
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Symfony\Component\HttpFoundation\Response
     */
    public static function respondError($errorCode=0, $message = "", $data = "", $extraHeaders = [])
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
                $statusCode = $errorCode;
                break;
        }

        if ($errorCode === 0 || $errorCode < 100 || $errorCode > 599) {
            $statusCode = 500; 
        }
        return self::respond($statusCode, $message, $data, $extraHeaders);
    }

    public static function cleanPaginationArray( $arr )
    {
        $arr = array_merge( $arr[ 'meta' ][ 'pagination' ] , $arr );
        unset( $arr[ 'meta' ] );
        return $arr;
    }

    public static function validateUserCan(string $capability, ...$objects){
        $can = (auth('api')->user())->can($capability, $objects);
        if(!$can){
            throw new \Exception( trans('auth.notauthorized'), 401 );
        }
    }
}
