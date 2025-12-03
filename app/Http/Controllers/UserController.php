<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(Request $request): JsonResponse
    {
        $users = $this->userService->getAllUsers();
        
        $usersList = [];
        foreach ($users as $user) {
            $roles = [];
            foreach ($user->roles as $role) {
                $roles[] = [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                ];
            }
            
            $usersList[] = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $roles,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $usersList,
        ], 200);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        }

        $rolesArray = $user->roles->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'roles' => $rolesArray,
            ],
        ], 200);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $authUser = $request->user();

        if ($authUser->id != $id && !$authUser->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this user',
            ], 403);
        }

        try {
            $updatedUser = $this->userService->updateUser($id, $request->validated());
            
            $rolesList = [];
            foreach ($updatedUser->roles as $role) {
                $rolesList[] = [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => [
                    'id' => $updatedUser->id,
                    'name' => $updatedUser->name,
                    'email' => $updatedUser->email,
                    'updated_at' => $updatedUser->updated_at,
                    'roles' => $rolesList,
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if ($user->id != $id && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete this user',
            ], 403);
        }

        if ($user->id == $id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete your own account',
            ], 403);
        }

        try {
            $this->userService->deleteUser($id);
            
            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}

