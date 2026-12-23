<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AttachCookieBearerToken;
use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        [$user, $token] = $this->authService->register($request->validated());

        return response()->json([
            'message' => 'Registration successful.',
            'user' => (new UserResource($user))->resolve($request),
            'token' => $token,
        ], 201)->withCookie($this->makeAuthCookie($token));
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->authService->attemptLogin($validated['email'], $validated['password']);

        if ($result['status'] === 'invalid_credentials') {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if ($result['status'] === 'suspended') {
            return response()->json(['message' => 'This account has been suspended.'], 403);
        }

        if ($result['status'] === 'deleted') {
            return response()->json(['message' => 'This account has been deleted.'], 403);
        }

        return response()->json([
            'message' => 'Login successful.',
            'user' => (new UserResource($result['user']))->resolve($request),
            'token' => $result['token'],
        ])->withCookie($this->makeAuthCookie($result['token']));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => (new UserResource($request->user()))->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout successful.',
        ])->withCookie(Cookie::forget(AttachCookieBearerToken::COOKIE_NAME));
    }

    public function deleteAccount(DeleteAccountRequest $request): JsonResponse
    {
        $status = $this->authService->deleteAccount(
            $request->user(),
            $request->validated()['password']
        );

        if ($status === 'invalid_password') {
            return response()->json(['message' => 'Password is incorrect.'], 422);
        }

        if ($status === 'already_deleted') {
            return response()->json(['message' => 'Account is already deleted.'], 409);
        }

        return response()->json([
            'message' => 'Account deleted successfully.',
        ])->withCookie(Cookie::forget(AttachCookieBearerToken::COOKIE_NAME));
    }

    private function makeAuthCookie(string $token)
    {
        $minutes = (int) config('sanctum.expiration', 120);

        return cookie(
            AttachCookieBearerToken::COOKIE_NAME,
            $token,
            $minutes > 0 ? $minutes : 120,
            '/',
            null,
            app()->isProduction(),
            true,
            false,
            'lax'
        );
    }
}
