<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CorsMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $allowedOrigins = env('CORS_ALLOWED_ORIGINS', '*');
        $allowedMethods = 'GET,POST,PUT,PATCH,DELETE,OPTIONS';
        $allowedHeaders = 'Content-Type, Authorization, X-Requested-With, Origin, Accept';
        $allowCredentials = env('CORS_ALLOW_CREDENTIALS', 'true');

        $headers = [
            'Access-Control-Allow-Origin' => $allowedOrigins,
            'Access-Control-Allow-Methods' => $allowedMethods,
            'Access-Control-Allow-Headers' => $allowedHeaders,
            'Access-Control-Allow-Credentials' => $allowCredentials,
        ];

        // Handle preflight
        if ($request->getMethod() === 'OPTIONS') {
            return response()->json([], 200, $headers);
        }

        $response = $next($request);

        foreach ($headers as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }
}
