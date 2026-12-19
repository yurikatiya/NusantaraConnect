<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiResources;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/^[a-z0-9_]{3,30}$/'],
            'display_name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'bio' => ['nullable', 'string', 'max:160'],
            'avatar_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $username = strtolower($data['username']);
        $email = strtolower($data['email']);

        if (User::where('username', $username)->exists()) {
            return response()->json(['message' => 'Username sudah digunakan.'], 409);
        }

        if (User::where('email', $email)->exists()) {
            return response()->json(['message' => 'Email sudah digunakan.'], 409);
        }

        $user = User::create([
            'username' => $username,
            'display_name' => $data['display_name'],
            'email' => $email,
            'password' => Hash::make($data['password']),
            'bio' => $data['bio'] ?? '',
            'avatar_url' => $data['avatar_url'] ?? null,
            'stats' => [
                'posts_count' => 0,
                'followers_count' => 0,
                'following_count' => 0,
            ],
        ]);

        $token = $this->issueToken($user);

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'token' => $token,
            'user' => ApiResources::user($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'user' => ApiResources::user($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => ApiResources::user($request->attributes->get('auth_user')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->attributes->get('auth_user');
        $user->auth_token_hash = null;
        $user->auth_token_created_at = null;
        $user->save();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function issueToken(User $user): string
    {
        $token = bin2hex(random_bytes(32));
        $user->auth_token_hash = hash('sha256', $token);
        $user->auth_token_created_at = now();
        $user->save();

        return $token;
    }
}
