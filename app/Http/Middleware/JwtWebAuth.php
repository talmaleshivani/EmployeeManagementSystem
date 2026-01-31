<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class JwtWebAuth
{
    public function handle(Request $request, Closure $next)
    {
        try {
            // Try to get token from Authorization header
            $token = $request->bearerToken();

            if (!$token) {
                // Try from cookie
                $token = $request->cookie('jwt_token');
            }

            if ($token) {
                JWTAuth::setToken($token);
                $user = JWTAuth::authenticate();
                if ($user) {
                    auth()->login($user);
                }
            }
        } catch (JWTException $e) {
            // Token invalid, do nothing, remain unauthenticated
        }

        return $next($request);
    }
}
