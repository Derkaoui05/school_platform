<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\AttendanceRecord;
use App\Models\CourseSession;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class AttendanceService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly AlertService $alertService,
    ) {}

    public function getSheet(CourseSession $session): array
    {
        $session->loadMissing([
            'teachingAssignment.schoolClass',
            'teachingAssignment.subject',
            'teachingAssignment.professor.user',
        ]);

        $classId = $session->teachingAssignment->school_class_id;
        $sessionDate = $session->session_date->toDateString();

        $enrollments = $session->teachingAssignment->schoolClass
            ->enrollments()
            ->with('student.user')
            ->where('started_at', '<=', $sessionDate)
            ->where(function ($q) use ($sessionDate): void {
                $q->whereNull('ended_at')
                    ->orWhere('ended_at', '>=', $sessionDate);
            })
            ->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Transferred->value])
            ->get()
            ->filter(fn ($enrollment) => $enrollment->student && ! $enrollment->student->isArchived())
            ->sortBy(fn ($enrollment) => $enrollment->student->user?->name ?? '')
            ->values();

        $existing = AttendanceRecord::query()
            ->where('course_session_id', $session->id)
            ->get()
            ->keyBy('student_id');

        $rows = $enrollments->map(function ($enrollment) use ($existing): array {
            $student = $enrollment->student;
            /** @var AttendanceRecord|null $record */
            $record = $existing->get($student->id);

            return [
                'student_id' => $student->id,
                'student_code' => $student->student_code,
                'student_name' => $student->user?->name ?? '',
                'status' => $record?->status->value ?? AttendanceStatus::Present->value,
                'late_minutes' => $record?->late_minutes,
                'is_justified' => $record?->is_justified ?? false,
                'note' => $record?->note,
            ];
        })->all();

        $windowHours = (int) Setting::getValue('attendance_edit_window_hours', 48);
        $editDeadline = $session->submitted_at?->copy()->addHours($windowHours);

        return [
            'session' => [
                'id' => $session->id,
                'session_date' => $sessionDate,
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'duration_minutes' => $session->duration_minutes,
                'absence_hours' => round($session->duration_minutes / 60, 2),
                'room' => $session->room,
                'type' => $session->type->value,
                'status' => $session->status->value,
                'cancel_reason' => $session->cancel_reason,
                'submitted_at' => $session->submitted_at?->toIso8601String(),
                'edit_deadline' => $editDeadline?->toIso8601String(),
                'class_name' => $session->teachingAssignment->schoolClass->name,
                'subject_name' => $session->teachingAssignment->subject->name,
                'professor_name' => $session->teachingAssignment->professor->user?->name,
            ],
            'students' => $rows,
        ];
    }

    /**
     * Save or submit an attendance sheet while enforcing all business rules.
     *
     * @param  array<int, array{student_id: string, status: string, late_minutes?: int|null, note?: string|null}>  $records
     */
    public function saveSheet(
        CourseSession $session,
        array $records,
        bool $submit,
        User $actor,
    ): array {
        $this->assertSessionEditable($session, $actor);

        $isOverride = $actor->isAdmin() && $this->isWindowExpired($session);

        DB::transaction(function () use ($session, $records, $submit, $actor, $isOverride): void {
            foreach ($records as $item) {
                $status = AttendanceStatus::from($item['status']);
                $lateMinutes = $status === AttendanceStatus::Late
                    ? (int) ($item['late_minutes'] ?? 0)
                    : null;

                $existing = AttendanceRecord::query()
                    ->where('course_session_id', $session->id)
                    ->where('student_id', $item['student_id'])
                    ->first();

                if ($existing) {
                    $old = [
                        'status' => $existing->status->value,
                        'late_minutes' => $existing->late_minutes,
                        'note' => $existing->note,
                    ];

                    $new = [
                        'status' => $status->value,
                        'late_minutes' => $lateMinutes,
                        'note' => $item['note'] ?? null,
                    ];

                    if ($old !== $new) {
                        $existing->update([
                            'status' => $status,
                            'late_minutes' => $lateMinutes,
                            'note' => $item['note'] ?? null,
                            'marked_by' => $actor->id,
                        ]);

                        $this->auditLogService->log(
                            $actor,
                            $existing,
                            $isOverride ? 'overridden' : 'updated',
                            $old,
                            $new,
                        );
                    }
                } else {
                    $record = AttendanceRecord::query()->create([
                        'course_session_id' => $session->id,
                        'student_id' => $item['student_id'],
                        'status' => $status,
                        'late_minutes' => $lateMinutes,
                        'note' => $item['note'] ?? null,
                        'marked_by' => $actor->id,
                    ]);

                    $this->auditLogService->log($actor, $record, 'created', null, [
                        'status' => $status->value,
                        'late_minutes' => $lateMinutes,
                        'note' => $item['note'] ?? null,
                    ]);
                }
            }

            if ($submit) {
                $oldStatus = $session->status->value;
                $session->update([
                    'status' => SessionStatus::Submitted,
                    'submitted_at' => $session->submitted_at ?? now(),
                    'submitted_by' => $session->submitted_by ?? $actor->id,
                ]);

                $this->auditLogService->log(
                    $actor,
                    $session,
                    $isOverride ? 'overridden' : 'submitted',
                    ['status' => $oldStatus],
                    ['status' => SessionStatus::Submitted->value],
                );
            } elseif ($session->status === SessionStatus::Scheduled) {
                $session->update(['status' => SessionStatus::InProgress]);
            }
        });

        if ($submit) {
            $this->alertService->evaluateSessionAlerts($session->refresh());
        }

        return $this->getSheet($session->refresh());
    }

    public function isWindowExpired(CourseSession $session): bool
    {
        if ($session->submitted_at === null) {
            return false;
        }

        $windowHours = (int) Setting::getValue('attendance_edit_window_hours', 48);

        return $session->submitted_at->copy()->addHours($windowHours)->isPast();
    }

    private function assertSessionEditable(CourseSession $session, User $actor): void
    {
        if ($session->status === SessionStatus::Cancelled) {
            throw new UnprocessableEntityHttpException(__('Impossible de faire l’appel sur une séance annulée.'));
        }

        if ($session->session_date->isFuture()) {
            throw new UnprocessableEntityHttpException(__('Impossible de faire l’appel sur une séance future.'));
        }

        if ($actor->isAdmin()) {
            return;
        }

        $session->loadMissing('teachingAssignment');
        if (! $actor->isProfessor() || ! $actor->professor || $session->teachingAssignment->professor_id !== $actor->professor->id) {
            throw new AccessDeniedHttpException(__('Vous n’êtes pas autorisé à modifier cette séance.'));
        }

        if ($this->isWindowExpired($session)) {
            throw new AccessDeniedHttpException(__('La feuille de présence ne peut plus être modifiée après 48 heures. Contactez un administrateur.'));
        }
    }
}
