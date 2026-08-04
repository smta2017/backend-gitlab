<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'oracle_bi_publisher' => [
        'url' => env('ORACLE_BI_PUBLISHER_URL', 'https://rltaipobi01a.adaa.gov.sa:9503/xmlpserver/services/v2/ReportService'),
        'user_id' => env('ORACLE_BI_PUBLISHER_USER_ID', 'SVC_MA_AIP'),
        'password' => env('ORACLE_BI_PUBLISHER_PASSWORD', 'P@ssw0rd@12'),
        'timeout' => env('ORACLE_BI_PUBLISHER_TIMEOUT', 600), // 10 minutes in seconds
        'connect_timeout' => env('ORACLE_BI_PUBLISHER_CONNECT_TIMEOUT', 120), // 2 minutes in seconds
        'read_timeout' => env('ORACLE_BI_PUBLISHER_READ_TIMEOUT', 600), // 10 minutes in seconds
        'report_path' => env('ORACLE_BI_PUBLISHER_REPORT_PATH','/Internal/MA/Maturity_DeepDive_OLTP/Maturity_DeepDive.xdo'), // 10 minutes in seconds
    ],

];
