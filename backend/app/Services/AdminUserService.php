<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class AdminUserService
{
    public function listUsers(): Collection
    {
        return User::query()
            ->with([
                'studentProfile',
                'ngoProfile',
                'campusProfile',
            ])
            ->orderByDesc('created_at')
            ->get();
    }

    public function suspend(User $admin, User $user): array
    {
        if ($admin->id === $user->id) {
            return ['code' => 422, 'message' => 'You cannot suspend your own account from user management.', 'user' => null];
        }

        if ($user->status === 'deleted') {
            return ['code' => 422, 'message' => 'Deleted account cannot be suspended.', 'user' => null];
        }

        if ($user->status === 'suspended') {
            return ['code' => 200, 'message' => 'Account is already suspended.', 'user' => $user];
        }

        $user->status = 'suspended';
        $user->save();
        $user->tokens()->delete();

        Log::info('audit.mutation', [
            'action' => 'user.suspend',
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
        ]);

        return ['code' => 200, 'message' => 'Account suspended successfully.', 'user' => $user->fresh()];
    }

    public function activate(User $user): array
    {
        if ($user->status === 'deleted') {
            return ['code' => 422, 'message' => 'Deleted account cannot be reactivated.', 'user' => null];
        }

        if ($user->status === 'active') {
            return ['code' => 200, 'message' => 'Account is already active.', 'user' => $user];
        }

        $user->status = 'active';
        $user->save();

        return ['code' => 200, 'message' => 'Account activated successfully.', 'user' => $user->fresh()];
    }

    public function softDelete(User $admin, User $user): array
    {
        if ($admin->id === $user->id) {
            return ['code' => 422, 'message' => 'You cannot delete your own account from user management. Use your profile Danger Zone instead.', 'user' => null];
        }

        if ($user->status === 'deleted') {
            return ['code' => 200, 'message' => 'Account is already deleted.', 'user' => $user];
        }

        $user->status = 'deleted';
        $user->save();
        $user->tokens()->delete();

        Log::info('audit.mutation', [
            'action' => 'user.soft_delete',
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
        ]);

        return ['code' => 200, 'message' => 'Account deleted successfully.', 'user' => $user->fresh()];
    }
}
