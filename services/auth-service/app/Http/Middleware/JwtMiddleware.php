<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtMiddleware
{
    private function getJwtSecret()
    {
        return config('jwt.secret');
    }

    public function handle($request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'error' => 'Token no proporcionado'
            ], 401);
        }

        try {
            $decoded = JWT::decode($token, new Key($this->getJwtSecret(), 'HS256'));

            // Agregar datos del token al request
            $request->auth = $decoded;

            return $next($request);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Token inválido o expirado',
                'message' => $e->getMessage()
            ], 401);
        }
    }
}
