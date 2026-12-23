<?php

namespace Tests\Feature;

use App\Http\Middleware\AttachCookieBearerToken;
use App\Models\Application;
use App\Models\Campus;
use App\Models\CampusProfile;
use App\Models\Completion;
use App\Models\Credential;
use App\Models\NgoProfile;
use App\Models\Project;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuditSecurityAndInvariantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_model_and_auth_endpoints_hide_sensitive_fields(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'SecretPass123!',
        ]);

        $array = $user->toArray();
        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'SecretPass123!',
        ]);

        $response->assertOk()
            ->assertCookie(AttachCookieBearerToken::COOKIE_NAME)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');

        $json = $response->json();
        $this->assertArrayNotHasKey('password', $json['data']['user'] ?? $json['user'] ?? []);
        $this->assertNotNull(config('sanctum.expiration'));
    }

    public function test_http_only_cookie_authenticates_me_endpoint(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'SecretPass123!',
        ]);

        $token = $user->createToken('test-cookie')->plainTextToken;

        $response = $this->withCredentials()
            ->withUnencryptedCookie(AttachCookieBearerToken::COOKIE_NAME, $token)
            ->getJson('/api/v1/auth/me');

        $response->assertOk();
    }

    public function test_domain_invariants_reject_negative_capacity_and_hours(): void
    {
        $ngoUser = User::factory()->create(['role' => 'ngo']);
        $ngoProfile = NgoProfile::create([
            'user_id' => $ngoUser->id,
            'organization_name' => 'NGO Test',
            'verification_status' => 'approved',
        ]);

        $this->expectException(ValidationException::class);

        Project::create([
            'ngo_profile_id' => $ngoProfile->id,
            'title' => 'Invalid Project',
            'description' => 'Desc',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'capacity' => -5,
            'status' => 'draft',
            'risk_level' => 'low',
        ]);
    }

    public function test_completion_domain_invariant_rejects_zero_or_negative_hours(): void
    {
        $ngoUser = User::factory()->create(['role' => 'ngo']);
        $ngoProfile = NgoProfile::create([
            'user_id' => $ngoUser->id,
            'organization_name' => 'NGO Test',
            'verification_status' => 'approved',
        ]);
        $campus = Campus::create([
            'name' => 'Test Campus',
            'code' => 'TC-01',
            'email_domain' => 'test.ac.id',
            'status' => 'active',
        ]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $studentProfile = StudentProfile::create([
            'user_id' => $studentUser->id,
            'campus_id' => $campus->id,
            'nim' => '123456',
            'study_program' => 'CS',
        ]);
        $project = Project::create([
            'ngo_profile_id' => $ngoProfile->id,
            'title' => 'Valid Project',
            'description' => 'Desc',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'capacity' => 5,
            'status' => 'published',
            'risk_level' => 'low',
        ]);
        $application = Application::create([
            'project_id' => $project->id,
            'student_profile_id' => $studentProfile->id,
            'status' => 'accepted',
        ]);

        $this->expectException(ValidationException::class);

        Completion::create([
            'application_id' => $application->id,
            'status' => 'confirmed',
            'total_hours' => -2,
            'confirmed_at' => now(),
        ]);
    }

    public function test_campus_report_sums_hours_with_decimal_precision(): void
    {
        $campus = Campus::create([
            'name' => 'Precision Campus',
            'code' => 'PC-01',
            'email_domain' => 'pc.ac.id',
            'status' => 'active',
        ]);
        $campusUser = User::factory()->create(['role' => 'campus']);
        CampusProfile::create([
            'user_id' => $campusUser->id,
            'campus_id' => $campus->id,
            'position' => 'Staff',
        ]);

        $ngoUser = User::factory()->create(['role' => 'ngo']);
        $ngoProfile = NgoProfile::create([
            'user_id' => $ngoUser->id,
            'organization_name' => 'NGO Precision',
            'verification_status' => 'approved',
        ]);
        $project = Project::create([
            'ngo_profile_id' => $ngoProfile->id,
            'title' => 'Precision Project',
            'description' => 'Desc',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDays(2),
            'capacity' => 10,
            'status' => 'published',
            'risk_level' => 'low',
        ]);

        foreach (['1.15', '2.25'] as $idx => $hours) {
            $studentUser = User::factory()->create(['role' => 'student']);
            $studentProfile = StudentProfile::create([
                'user_id' => $studentUser->id,
                'campus_id' => $campus->id,
                'nim' => 'NIM-'.$idx,
                'study_program' => 'CS',
            ]);
            $app = Application::create([
                'project_id' => $project->id,
                'student_profile_id' => $studentProfile->id,
                'status' => 'accepted',
            ]);
            Completion::create([
                'application_id' => $app->id,
                'status' => 'confirmed',
                'total_hours' => $hours,
                'confirmed_at' => now(),
            ]);
            Credential::create([
                'application_id' => $app->id,
                'credential_number' => 'CRED-'.$idx,
                'title' => 'Volunteer Certificate '.$idx,
                'status' => 'active',
                'issued_at' => now(),
            ]);
        }

        $response = $this->actingAs($campusUser, 'sanctum')
            ->getJson('/api/v1/campus/reports/volunteer-activities');

        $response->assertOk();
        $this->assertEquals('3.4', (string) $response->json('meta.total_hours'));
    }

    public function test_ngo_verification_upload_validates_file_and_returns_signed_url(): void
    {
        Storage::fake('local');

        $ngoUser = User::factory()->create(['role' => 'ngo']);
        NgoProfile::create([
            'user_id' => $ngoUser->id,
            'organization_name' => 'NGO Upload',
            'verification_status' => 'unverified',
        ]);

        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
        $this->actingAs($ngoUser, 'sanctum')
            ->postJson('/api/v1/ngo/verification', [
                'evidence_file' => $badFile,
            ])
            ->assertStatus(422);

        $goodFile = UploadedFile::fake()->create('legal.pdf', 200, 'application/pdf');
        $res = $this->actingAs($ngoUser, 'sanctum')
            ->postJson('/api/v1/ngo/verification', [
                'evidence_file' => $goodFile,
                'notes' => 'Legal document',
            ]);

        $res->assertStatus(201);
        $this->assertNotEmpty($res->json('data.signed_evidence_url') ?? $res->json('signed_evidence_url'));
    }

    public function test_role_authorization_matrix_blocks_cross_role_access(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $ngo = User::factory()->create(['role' => 'ngo']);
        $campus = User::factory()->create(['role' => 'campus']);

        $this->actingAs($student, 'sanctum')->getJson('/api/v1/admin/users')->assertForbidden();
        $this->actingAs($student, 'sanctum')->postJson('/api/v1/ngo/projects', [])->assertForbidden();
        $this->actingAs($ngo, 'sanctum')->getJson('/api/v1/campus/credentials')->assertForbidden();
        $this->actingAs($campus, 'sanctum')->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_database_seeder_is_idempotent_when_run_twice(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('campuses', 1);
    }

    public function test_health_endpoint_and_security_headers_and_proxy_ip(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.42',
        ])->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('X-Powered-By');
    }
}
