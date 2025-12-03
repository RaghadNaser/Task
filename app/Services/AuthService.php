<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Carbon\Carbon;

class AuthService
{
    private string $secretKey;

    public function __construct()
    {
        $key = config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }
        $this->secretKey = $key;
    }

    public function register(array $data): array
    {
        $newUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $defaultRole = Role::where('slug', 'user')->first();
        if ($defaultRole) {
            $newUser->roles()->attach($defaultRole);
        }

        $jwtToken = $this->generateToken($newUser);
        $newUser->load('roles');

        return [
            'user' => $newUser,
            'token' => $jwtToken,
        ];
    }

    public function login(array $credentials): array
    {
        $authAttempt = Auth::attempt($credentials);
        
        if (!$authAttempt) {
            throw new \Exception('Invalid credentials', 401);
        }

        $authenticatedUser = Auth::user();
        $authToken = $this->generateToken($authenticatedUser);
        $authenticatedUser->load('roles');

        return [
            'user' => $authenticatedUser,
            'token' => $authToken,
        ];
    }

    public function logout(): bool
    {
        Auth::logout();
        return true;
    }

    private function generateToken(User $user): string
    {
        $now = Carbon::now();
        $expiresAt = $now->addDays(30);
        
        $tokenData = [
            'iss' => config('app.url'),
            'iat' => $now->timestamp,
            'exp' => $expiresAt->timestamp,
            'sub' => $user->id,
            'email' => $user->email,
        ];

        $encodedToken = JWT::encode($tokenData, $this->secretKey, 'HS256');
        
        return $encodedToken;
    }

    public function verifyToken(string $token): ?object
    {
        try {
            return JWT::decode($token, new Key($this->secretKey, 'HS256'));
        } catch (\Exception $e) {
            return null;
        }
    }
}

