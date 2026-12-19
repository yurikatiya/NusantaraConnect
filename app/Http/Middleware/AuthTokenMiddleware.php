<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Token akses wajib disertakan.'], 401);
        }

        $user = User::where('auth_token_hash', hash('sha256', $token))->first();

        if (! $user) {
            return response()->json(['message' => 'Token akses tidak valid.'], 401);
        }

        if (! $user->auth_token_created_at || $user->auth_token_created_at->lt(now()->subDays(30))) {
            return response()->json(['message' => 'Token akses kedaluwarsa.'], 401);
        }

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }
}
