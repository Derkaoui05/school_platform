<?php

namespace Tests\Feature\Api;

use App\Enums\SessionStatus;
use App\Models\AcademicYear;
use App\Models\CourseSession;
use App\Models\Professor;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function mathAssignment(): TeachingAssignment
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail()->professor;

        return TeachingAssignment::query()
            ->where('professor_id', $profMath->id)
            ->firstOrFail();
    }

    public function test_timetable_slot_generates_dated_sessions_idempotently(): void
    {
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $year = AcademicYear::query()->where('is_current', true)->firstOrFail();
        $assignment = $this->mathAssignment();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/timetable-slots', [
                'academic_year_id' => $year->id,
                'teaching_assignment_id' => $assignment->id,
                'day_of_week' => 1, // Monday
                'start_time' => '08:00',
                'end_time' => '10:00',
                'room' => 'B12',
                'effective_from' => '2026-10-01',
                'effective_until' => '2026-10-31',
            ])
            ->assertStatus(201);

        // Two Mondays between 2026-10-01 and 2026-10-14 (Oct 5 and Oct 12)
        $first = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/timetable-slots/generate-sessions', [
                'from' => '2026-10-01',
                'to' => '2026-10-14',
                'academic_year_id' => $year->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.skipped', 0);

        // Re-running is idempotent
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/timetable-slots/generate-sessions', [
                'from' => '2026-10-01',
                'to' => '2026-10-14',
                'academic_year_id' => $year->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.created', 0)
            ->assertJsonPath('data.skipped', 2);

        $session = CourseSession::query()->firstOrFail();
        $this->assertSame(120, $session->duration_minutes);
    }

    public function test_professor_can_take_attendance_defaulting_present_and_writes_audit_log(): void
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $assignment = $this->mathAssignment();
        $student1 = Student::query()->where('student_code', 'STU-001')->firstOrFail();
        $student2 = Student::query()->where('student_code', 'STU-002')->firstOrFail();

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 120,
            'status' => SessionStatus::Scheduled,
        ]);

        // Default sheet marks everyone present
        $sheet = $this->actingAs($profMath, 'sanctum')
            ->getJson("/api/v1/sessions/{$session->id}/attendance")
            ->assertOk()
            ->json('data.students');

        $this->assertCount(3, $sheet);
        $this->assertSame('present', $sheet[0]['status']);

        // Mark student1 absent and student2 late
        $this->actingAs($profMath, 'sanctum')
            ->putJson("/api/v1/sessions/{$session->id}/attendance", [
                'submit' => true,
                'records' => [
                    ['student_id' => $student1->id, 'status' => 'absent'],
                    ['student_id' => $student2->id, 'status' => 'late', 'late_minutes' => 15],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.session.status', 'submitted');

        $this->assertDatabaseHas('attendance_records', [
            'course_session_id' => $session->id,
            'student_id' => $student1->id,
            'status' => 'absent',
        ]);
        $this->assertDatabaseHas('attendance_records', [
            'course_session_id' => $session->id,
            'student_id' => $student2->id,
            'status' => 'late',
            'late_minutes' => 15,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $profMath->id,
            'action' => 'submitted',
        ]);
    }

    public function test_48_hour_edit_window_blocks_professor_and_allows_admin_override(): void
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@school.test')->firstOrFail();
        $assignment = $this->mathAssignment();
        $student = Student::query()->where('student_code', 'STU-001')->firstOrFail();

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->subDays(3)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 120,
            'status' => SessionStatus::Submitted,
            'submitted_at' => now()->subHours(49),
            'submitted_by' => $profMath->id,
        ]);

        // Professor blocked after 48h
        $this->actingAs($profMath, 'sanctum')
            ->putJson("/api/v1/sessions/{$session->id}/attendance", [
                'submit' => true,
                'records' => [
                    ['student_id' => $student->id, 'status' => 'absent'],
                ],
            ])
            ->assertForbidden();

        // Admin can override and it logs overridden action
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/sessions/{$session->id}/attendance", [
                'submit' => true,
                'records' => [
                    ['student_id' => $student->id, 'status' => 'absent'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'overridden',
        ]);
    }

    public function test_cannot_take_attendance_on_cancelled_or_future_session(): void
    {
        $profMath = User::query()->where('email', 'prof.math@school.test')->firstOrFail();
        $assignment = $this->mathAssignment();
        $student = Student::query()->where('student_code', 'STU-001')->firstOrFail();

        $cancelled = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 120,
            'status' => SessionStatus::Cancelled,
            'cancel_reason' => 'Grève',
        ]);

        $future = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->addDays(2)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 120,
            'status' => SessionStatus::Scheduled,
        ]);

        $this->actingAs($profMath, 'sanctum')
            ->putJson("/api/v1/sessions/{$cancelled->id}/attendance", [
                'records' => [['student_id' => $student->id, 'status' => 'absent']],
            ])
            ->assertStatus(422);

        $this->actingAs($profMath, 'sanctum')
            ->putJson("/api/v1/sessions/{$future->id}/attendance", [
                'records' => [['student_id' => $student->id, 'status' => 'absent']],
            ])
            ->assertStatus(422);
    }

    public function test_other_professor_cannot_view_or_edit_unassigned_session(): void
    {
        $profPhys = User::query()->where('email', 'prof.phys@school.test')->firstOrFail();
        $assignment = $this->mathAssignment();

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $assignment->id,
            'session_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'duration_minutes' => 120,
            'status' => SessionStatus::Scheduled,
        ]);

        $this->actingAs($profPhys, 'sanctum')
            ->getJson("/api/v1/sessions/{$session->id}/attendance")
            ->assertForbidden();
    }
}
