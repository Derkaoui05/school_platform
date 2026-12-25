<?php

namespace Tests\Feature\Api;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Models\AttendanceRecord;
use App\Models\CourseSession;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    private function createAbsence(Student $student, int $durationMinutes = 180, ?string $date = null): AttendanceRecord
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail()->professor;
        $assignment = TeachingAssignment::query()->where('professor_id', $profMath->id)->firstOrFail();

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => $date ?? now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '11:00',
            'duration_minutes' => $durationMinutes,
            'status' => SessionStatus::Submitted,
            'submitted_at' => now(),
        ]);

        return AttendanceRecord::query()->create([
            'course_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'is_justified' => false,
        ]);
    }

    public function test_student_uploads_justification_and_admin_approval_justifies_absence(): void
    {
        $studentUser = User::query()->where('email', 'student1@school.test')->firstOrFail();
        $otherStudent = User::query()->where('email', 'student2@school.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $record = $this->createAbsence($studentUser->student, 120);

        $file = UploadedFile::fake()->create('certificat.pdf', 120, 'application/pdf');

        $res = $this->actingAs($studentUser, 'sanctum')
            ->post('/api/v1/justifications', [
                'date_from' => now()->toDateString(),
                'date_to' => now()->toDateString(),
                'reason' => 'Certificat médical',
                'file' => $file,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $justificationId = $res->json('data.id');

        // Other student cannot view or download private file
        $this->actingAs($otherStudent, 'sanctum')
            ->get("/api/v1/justifications/{$justificationId}/file")
            ->assertForbidden();

        // Owner can download
        $this->actingAs($studentUser, 'sanctum')
            ->get("/api/v1/justifications/{$justificationId}/file")
            ->assertOk();

        // Admin approves -> marks absence as justified & notifies student
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/justifications/{$justificationId}/review", [
                'status' => 'approved',
                'admin_comment' => 'Certificat valide',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertTrue($record->fresh()->is_justified);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $studentUser->id,
            'type' => 'justification_reviewed',
        ]);
    }

    public function test_threshold_alert_notifies_admin_and_professor_on_attendance_submit(): void
    {
        Setting::setValue('max_unjustified_hours_per_subject', 2);

        $profUser = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $student = Student::query()->where('student_code', 'STU-001')->firstOrFail();
        $assignment = TeachingAssignment::query()->where('professor_id', $profUser->professor->id)->firstOrFail();

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '11:00',
            'duration_minutes' => 180, // 3h > 2h threshold
            'status' => SessionStatus::Scheduled,
        ]);

        $this->actingAs($profUser, 'sanctum')
            ->putJson("/api/v1/sessions/{$session->id}/attendance", [
                'submit' => true,
                'records' => [
                    ['student_id' => $student->id, 'status' => 'absent'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => 'threshold_alert',
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $profUser->id,
            'type' => 'threshold_alert',
        ]);
    }

    public function test_dashboard_overview_rates_trends_and_exports_work(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $student = Student::query()->where('student_code', 'STU-001')->firstOrFail();
        $this->createAbsence($student, 120);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/dashboard/overview')
            ->assertOk()
            ->assertJsonPath('data.absent_count', 1)
            ->assertJsonPath('data.total_absence_hours', 2);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/dashboard/absence-rates?group_by=class')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/dashboard/trends')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')
            ->get('/api/v1/exports/absences?format=xlsx')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin, 'sanctum')
            ->get('/api/v1/exports/absences?format=csv')
            ->assertOk();

        $pdfRes = $this->actingAs($admin, 'sanctum')
            ->get('/api/v1/exports/absences?format=pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }

    public function test_admin_can_update_settings_and_read_audit_logs(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/v1/settings', [
                'settings' => [
                    ['key' => 'max_unjustified_hours_per_subject', 'value' => 8],
                ],
            ])
            ->assertOk();

        $this->assertSame(8, Setting::getValue('max_unjustified_hours_per_subject'));

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/audit-logs')
            ->assertOk();
    }

    public function test_filament_admin_pages_and_resources_are_accessible_to_admin(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/settings')
            ->assertOk();
    }
}
