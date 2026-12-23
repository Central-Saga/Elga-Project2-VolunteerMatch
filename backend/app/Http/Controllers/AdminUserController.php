<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminUserController extends Controller
{
    public function __construct(private readonly AdminUserService $userService) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $users = $this->userService->listUsers();

        return response()->json([
            'message' => 'Users retrieved successfully.',
            'data' => UserResource::collection($users)->resolve(request()),
        ]);
    }

    public function suspend(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        $result = $this->userService->suspend($request->user(), $user);

        return response()->json([
            'message' => $result['message'],
            ...($result['user'] ? ['data' => (new UserResource($result['user']))->resolve($request)] : []),
        ], $result['code']);
    }

    public function activate(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        $result = $this->userService->activate($user);

        return response()->json([
            'message' => $result['message'],
            ...($result['user'] ? ['data' => (new UserResource($result['user']))->resolve($request)] : []),
        ], $result['code']);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage', $user);

        $result = $this->userService->softDelete($request->user(), $user);

        return response()->json([
            'message' => $result['message'],
            ...($result['user'] ? ['data' => (new UserResource($result['user']))->resolve($request)] : []),
        ], $result['code']);
    }
}
