<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $allowedOrigins =  ['*'];

        if (env('APP_ENV') == 'production') {
            $allowedOrigins = ['https://ma.adaa.gov.sa', 'https://ma-be.adaa.gov.sa','http://10.255.15.3:8070', 'http://10.255.15.50:8070' ];
        }elseif (env('APP_ENV') == 'staging'){
            // $allowedOrigins = ['https://10.110.119.42:9090','https://10.110.119.42','http://10.110.87.18:8070','http://10.110.87.18','https://10.110.119.42','https://ma-stg.adaa.gov.sa','http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
        }elseif (env('APP_ENV') == 'development'){
            // $allowedOrigins = ['https://10.110.119.42:9090','https://10.110.119.42','http://10.110.87.18:8070','http://10.110.87.18','https://10.110.119.42','https://ma-stg.adaa.gov.sa','http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
        }else{
           //  $allowedOrigins = ['http://localhost:3000/','http://localhost:3001','http://localhost:8000'];
        }

     $origin = $request->headers->get('Origin');

        error_log($origin);
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        // Add CSP header
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' https://storage.googleapis.com; object-src 'none';");
        // Remove headers
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // Optionally, you can set other security headers
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        if (in_array($origin, $allowedOrigins)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE,OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
            return $response;
        }

        return $response;
    }
}
