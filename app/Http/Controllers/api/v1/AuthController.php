<?php

namespace App\Http\Controllers\api\v1;

use App\Enums\HttpStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuthRequest\LoginRequest;
use App\Http\Requests\AuthRequest\RegisterRequest;
use App\Http\Resources\LoginResource;
use App\Http\Resources\RegisterResource;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'role_id' => 1,
                'password' => Hash::make($request->password),
            ]);

            DB::commit();
            return response()->json([
                'message' => 'User registered successfully',
                'user' => new RegisterResource($user)
            ], HttpStatus::CREATED->value);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Registration Error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }


    public function login(LoginRequest $request)
    {
        try {
            $credentials = $request->only('email', 'password');

            // ✅ Use JWT guard instead of default web guard
            if (!$token = Auth::guard('api')->attempt($credentials)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], HttpStatus::UNAUTHORIZED->value);
            }

            return response()->json([
                'success' => true,
                'token' => $token,
                'user' => new LoginResource(Auth::guard('api')->user())
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            Log::error('Login failed Error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }


    public function me()
    {
        try {
            return response()->json([
                'success' => true,
                'user' => new LoginResource(Auth::guard('api')->user())
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch user',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }



    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ], HttpStatus::OK->value);
        } catch (\Exception $e) {
            Log::error('Logout failed Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
                'error' => $e->getMessage()
            ], HttpStatus::INTERNAL_SERVER_ERROR->value);
        }
    }
}
