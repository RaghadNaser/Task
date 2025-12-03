<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuth
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $bearerToken = $request->bearerToken();

        if (empty($bearerToken)) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication token required',
            ], 401);
        }

        $tokenPayload = $this->authService->verifyToken($bearerToken);

        if ($tokenPayload === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired token',
            ], 401);
        }

        $userId = $tokenPayload->sub;
        $foundUser = \App\Models\User::find($userId);

        if ($foundUser === null) {
            return response()->json([
                'success' => false,
                'message' => 'User not found',
            ], 401);
        }

        $request->setUserResolver(function () use ($foundUser) {
            return $foundUser;
        });

        return $next($request);
    }
}

