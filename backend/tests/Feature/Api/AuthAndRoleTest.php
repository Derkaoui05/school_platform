<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\Professor;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'version' => 'v1',
            ]);
    }

    public function test_user_can_authenticate_with_mobile_token_and_fetch_profile(): void
    {
        $response = $this->postJson('/api/v1/auth/token', [
            'email' => 'prof.math@school.test',
            'password' => 'password',
            'device_name' => 'expo-test',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'role', 'locale', 'professor'],
                ],
            ]);

        $token = $response->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'prof.math@school.test')
            ->assertJsonPath('data.role', 'professor');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_token',
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_invalid_credentials_return_consistent_error_format(): void
    {
        $this->postJson('/api/v1/auth/token', [
            'email' => 'admin@school.test',
            'password' => 'wrong-password',
        ])
            ->assertStatus(401)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_disabled_or_archived_user_cannot_login(): void
    {
        $user = User::query()->create([
            'name' => 'Archived User',
            'email' => 'archived@school.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Professor,
            'is_active' => true,
            'archived_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/token', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_role_middleware_enforces_access_control(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $professor = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $student = User::query()->where('email', 'student1@school.test')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/ping')
            ->assertOk();

        $this->actingAs($professor, 'sanctum')
            ->getJson('/api/v1/admin/ping')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($professor, 'sanctum')
            ->getJson('/api/v1/professor/ping')
            ->assertOk();

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/professor/ping')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/student/ping')
            ->assertOk();
    }

    public function test_user_can_update_locale_to_arabic(): void
    {
        $student = User::query()->where('email', 'student1@school.test')->firstOrFail();

        $this->actingAs($student, 'sanctum')
            ->patchJson('/api/v1/auth/locale', ['locale' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.locale', 'ar');

        $this->assertSame('ar', $student->fresh()->locale);
    }

    public function test_professor_only_sees_assigned_classes_and_students(): void
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $classA = SchoolClass::query()->where('name', '2BAC-SM-A')->firstOrFail();
        $classB = SchoolClass::query()->where('name', '2BAC-PC-B')->firstOrFail();
        $studentInA = Student::query()->where('student_code', 'STU-001')->firstOrFail();
        $studentInB = Student::query()->where('student_code', 'STU-004')->firstOrFail();

        $this->assertTrue($profMath->can('view', $classA));
        $this->assertFalse($profMath->can('view', $classB));
        $this->assertTrue($profMath->can('view', $studentInA));
        $this->assertFalse($profMath->can('view', $studentInB));

        // Hard delete is never permitted, even for admin
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $this->assertFalse($admin->can('delete', $classA));
        $this->assertFalse($admin->can('delete', $studentInA));
    }

    public function test_unauthenticated_request_returns_consistent_401(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
