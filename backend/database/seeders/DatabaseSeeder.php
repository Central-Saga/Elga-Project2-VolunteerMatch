<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\CampusProfile;
use App\Models\NgoProfile;
use App\Models\Project;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database idempotently for all roles.
     */
    public function run(): void
    {
        $password = (string) env('SEED_PASSWORD', 'Password123!');

        $campus = Campus::updateOrCreate(
            ['code' => 'UNIV-DEMO'],
            [
                'name' => 'Universitas Demo Volunteer Match',
                'email_domain' => 'volunteermatch.test',
                'address' => 'Jl. Pendidikan No. 1, Jakarta',
                'status' => 'active',
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@volunteermatch.test'],
            [
                'name' => 'Admin VolunteerMatch',
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $campusUser = User::updateOrCreate(
            ['email' => 'campus@volunteermatch.test'],
            [
                'name' => 'Campus Coordinator',
                'password' => Hash::make($password),
                'role' => 'campus',
                'email_verified_at' => now(),
            ]
        );

        CampusProfile::updateOrCreate(
            ['user_id' => $campusUser->id],
            [
                'campus_id' => $campus->id,
                'position' => 'Kemahasiswaan',
            ]
        );

        $ngoUser = User::updateOrCreate(
            ['email' => 'ngo@volunteermatch.test'],
            [
                'name' => 'NGO Peduli Nusantara',
                'password' => Hash::make($password),
                'role' => 'ngo',
                'email_verified_at' => now(),
            ]
        );

        $ngoProfile = NgoProfile::updateOrCreate(
            ['user_id' => $ngoUser->id],
            [
                'organization_name' => 'Yayasan Peduli Nusantara',
                'description' => 'Organisasi sosial untuk pendidikan dan lingkungan.',
                'website' => 'https://pedulinusantara.example.org',
                'verification_status' => 'verified',
            ]
        );

        $studentUser = User::updateOrCreate(
            ['email' => 'student@volunteermatch.test'],
            [
                'name' => 'Student Volunteer',
                'password' => Hash::make($password),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        );

        StudentProfile::updateOrCreate(
            ['user_id' => $studentUser->id],
            [
                'campus_id' => $campus->id,
                'nim' => '20260001',
                'study_program' => 'Teknik Informatika',
                'skills' => ['teaching', 'teamwork'],
                'interests' => ['education', 'environment'],
            ]
        );

        Project::updateOrCreate(
            [
                'ngo_profile_id' => $ngoProfile->id,
                'title' => 'Kelas Literasi Digital Komunitas',
            ],
            [
                'description' => 'Pendampingan literasi digital bagi pelajar sekolah menengah.',
                'location' => 'Jakarta Selatan',
                'start_at' => now()->addDays(7),
                'end_at' => now()->addDays(14),
                'capacity' => 20,
                'required_skills' => ['teaching'],
                'required_interests' => ['education'],
                'status' => 'published',
                'risk_level' => 'low',
            ]
        );
    }
}
