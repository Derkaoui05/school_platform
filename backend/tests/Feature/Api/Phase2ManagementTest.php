<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase2ManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_create_update_and_archive_student_without_hard_delete(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $classA = SchoolClass::query()->where('name', '2BAC-SM-A')->firstOrFail();

        $createRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/students', [
                'student_code' => 'STU-100',
                'name' => 'Lina Mansouri',
                'email' => 'lina@school.test',
                'school_class_id' => $classA->id,
                'phone' => '+212622000100',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.student_code', 'STU-100')
            ->assertJsonPath('data.active_enrollment.school_class_id', $classA->id);

        $studentId = $createRes->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/students/{$studentId}", [
                'phone' => '+212622000999',
            ])
            ->assertOk()
            ->assertJsonPath('data.phone', '+212622000999');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/students/{$studentId}/archive")
            ->assertOk();

        $student = Student::query()->findOrFail($studentId);
        $this->assertNotNull($student->archived_at);
        $this->assertFalse($student->user->is_active);
    }

    public function test_transfer_between_classes_preserves_enrollment_history(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $student = Student::query()->where('student_code', 'STU-001')->firstOrFail();
        $classB = SchoolClass::query()->where('name', '2BAC-PC-B')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/students/{$student->id}/transfer", [
                'school_class_id' => $classB->id,
                'effective_date' => '2026-11-01',
                'reason' => 'Changement de filière',
            ])
            ->assertOk()
            ->assertJsonPath('data.school_class_id', $classB->id)
            ->assertJsonPath('data.status', 'active');

        $this->assertSame(2, $student->enrollments()->count());
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'status' => 'transferred',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'school_class_id' => $classB->id,
            'status' => 'active',
        ]);
    }

    public function test_professor_only_lists_assigned_classes_and_students(): void
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail();

        $classes = $this->actingAs($profMath, 'sanctum')
            ->getJson('/api/v1/classes')
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $classes);
        $this->assertSame('2BAC-SM-A', $classes[0]['name']);

        $students = $this->actingAs($profMath, 'sanctum')
            ->getJson('/api/v1/students')
            ->assertOk()
            ->json('data');

        $this->assertCount(3, $students);
    }

    public function test_csv_import_creates_valid_students_and_reports_row_errors(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $year = AcademicYear::query()->where('is_current', true)->firstOrFail();

        $csv = implode("\n", [
            'student_code,name,email,class_name',
            'STU-201,Adam Zahir,adam.zahir@school.test,2BAC-SM-A',
            'STU-001,Duplicate Code,dup@school.test,2BAC-SM-A',
            'STU-202,Bad Email,not-an-email,2BAC-SM-A',
            'STU-203,Bad Class,bad.class@school.test,UNKNOWN-CLASS',
            'STU-204,Sara Kabbaj,sara.kabbaj@school.test,2BAC-PC-B',
        ]);

        $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

        $response = $this->actingAs($admin, 'sanctum')
            ->post('/api/v1/students/import', [
                'file' => $file,
                'academic_year_id' => $year->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.total_rows', 5)
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.failed', 3);

        $errors = $response->json('data.errors');
        $this->assertCount(3, $errors);
        $this->assertSame(3, $errors[0]['row']);
        $this->assertSame(4, $errors[1]['row']);
        $this->assertSame(5, $errors[2]['row']);

        $this->assertDatabaseHas('students', ['student_code' => 'STU-201']);
        $this->assertDatabaseHas('students', ['student_code' => 'STU-204']);
    }

    public function test_student_cannot_access_admin_management_endpoints(): void
    {
        $student = User::query()->where('email', 'student1@school.test')->firstOrFail();

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/v1/subjects', ['code' => 'FR', 'name' => 'Français'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/classes')
            ->assertForbidden();
    }
}
