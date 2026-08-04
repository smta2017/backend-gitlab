<?php
$allowed_origins =  ['*'];

if (env('APP_ENV') == 'production') {
    $allowed_origins = ['https://ma.adaa.gov.sa/', 'https://ma-be.adaa.gov.sa/','http://10.255.15.3:8070', 'http://10.255.15.50:8070' ];
}elseif (env('APP_ENV') == 'staging'){
   // $allowed_origins = ['https://10.110.119.42:9090','https://10.110.119.42','http://10.110.87.18:8070','http://10.110.87.18','https://10.110.119.42','https://ma-stg.adaa.gov.sa','http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
}elseif (env('APP_ENV') == 'development'){
   // $allowed_origins = ['https://10.110.119.42:9090','https://10.110.119.42','http://10.110.87.18:8070','http://10.110.87.18','https://10.110.119.42','https://ma-stg.adaa.gov.sa','http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
}else{
   // $allowed_origins = ['http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
}

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowed_origins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];



