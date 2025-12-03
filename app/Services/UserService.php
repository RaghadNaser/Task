<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function getAllUsers(): \Illuminate\Database\Eloquent\Collection
    {
        return User::with('roles')->get();
    }

    public function getUserById(int $id): ?User
    {
        $user = User::with('roles')->find($id);
        return $user;
    }

    public function updateUser(int $userId, array $data): User
    {
        $user = User::findOrFail($userId);

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['email'])) {
            $user->email = $data['email'];
        }

        if (isset($data['password']) && $data['password'] !== null && $data['password'] !== '') {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $user->load('roles');

        return $user;
    }

    public function deleteUser(int $userId): bool
    {
        $user = User::findOrFail($userId);
        
        DB::transaction(function () use ($user) {
            $user->roles()->detach();
            $user->delete();
        });

        return true;
    }

    public function getUserByEmail(string $email): ?User
    {
        return User::with('roles')->where('email', $email)->first();
    }
}

