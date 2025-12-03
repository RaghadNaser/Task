<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register($request->validated());
            $user = $result['user'];
            $token = $result['token'];

            $userRoles = [];
            foreach ($user->roles as $role) {
                $userRoles[] = [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'roles' => $userRoles,
                    ],
                    'token' => $token,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $loginResult = $this->authService->login($request->validated());
            
            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $loginResult['user']->id,
                        'name' => $loginResult['user']->name,
                        'email' => $loginResult['user']->email,
                        'roles' => $loginResult['user']->roles->map(fn($r) => [
                            'id' => $r->id,
                            'name' => $r->name,
                            'slug' => $r->slug,
                        ]),
                    ],
                    'token' => $loginResult['token'],
                ],
            ], 200);
        } catch (\Exception $e) {
            $statusCode = $e->getCode() ?: 401;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $this->authService->logout();
        } catch (\Exception $e) {
            // Logout should always succeed
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        $currentUser = $request->user();
        
        $rolesData = $currentUser->roles->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $currentUser->id,
                'name' => $currentUser->name,
                'email' => $currentUser->email,
                'roles' => $rolesData,
            ],
        ], 200);
    }
}

