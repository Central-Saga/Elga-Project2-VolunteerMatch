<?php

namespace App\Services;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function register(array $validated): array
    {
        return DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
            ]);

            if ($validated['role'] === 'student') {
                StudentProfile::create([
                    'user_id' => $user->id,
                    'campus_id' => $validated['campus_id'],
                    'nim' => $validated['nim'],
                    'study_program' => $validated['study_program'],
                    'interests' => [],
                    'skills' => [],
                    'availability' => [],
                    'location' => null,
                    'bio' => null,
                    'avatar_url' => null,
                    'profile_completion' => 33,
                ]);
            }

            $token = $user->createToken('auth-token')->plainTextToken;

            return [$user, $token];
        });
    }

    public function attemptLogin(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return ['status' => 'invalid_credentials', 'user' => null, 'token' => null];
        }

        if ($user->status === 'suspended') {
            return ['status' => 'suspended', 'user' => $user, 'token' => null];
        }

        if ($user->status === 'deleted') {
            return ['status' => 'deleted', 'user' => $user, 'token' => null];
        }

        $token = $user->createToken('volunteer-match')->plainTextToken;

        return ['status' => 'ok', 'user' => $user, 'token' => $token];
    }

    public function deleteAccount(User $user, string $password): string
    {
        if (! Hash::check($password, $user->password)) {
            return 'invalid_password';
        }

        if ($user->status === 'deleted') {
            return 'already_deleted';
        }

        $user->status = 'deleted';
        $user->save();
        $user->tokens()->delete();

        return 'deleted';
    }
}
