<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $currentUser = $request->user();

        if ($currentUser === null) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied',
            ], 403);
        }

        if (!$currentUser->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied',
            ], 403);
        }

        return $next($request);
    }
}

