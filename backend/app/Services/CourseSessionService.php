<?php

namespace App\Services;

use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Models\CourseSession;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CourseSessionService
{
    public function __construct(
        private readonly TimetableService $timetableService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createMakeupSession(array $data, ?User $actor = null): CourseSession
    {
        if ($data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => [__('L’heure de fin doit être postérieure à l’heure de début.')],
            ]);
        }

        $duration = $this->timetableService->calculateDurationMinutes($data['start_time'], $data['end_time']);

        $session = CourseSession::query()->create([
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'timetable_slot_id' => null,
            'session_date' => $data['session_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'duration_minutes' => $duration,
            'room' => $data['room'] ?? null,
            'type' => SessionType::Makeup,
            'status' => SessionStatus::Scheduled,
        ]);

        $this->auditLogService->log($actor, $session, 'makeup_created', null, [
            'session_date' => $session->session_date?->toDateString(),
            'start_time' => $session->start_time,
            'end_time' => $session->end_time,
            'duration_minutes' => $duration,
        ]);

        return $session->load(['teachingAssignment.professor.user', 'teachingAssignment.subject', 'teachingAssignment.schoolClass']);
    }

    public function cancel(CourseSession $session, ?string $reason = null, ?User $actor = null): CourseSession
    {
        if ($session->status === SessionStatus::Cancelled) {
            return $session;
        }

        if ($session->status === SessionStatus::Submitted) {
            throw ValidationException::withMessages([
                'status' => [__('Impossible d’annuler une séance dont l’appel a déjà été soumis.')],
            ]);
        }

        $old = ['status' => $session->status->value];

        $session->update([
            'status' => SessionStatus::Cancelled,
            'cancel_reason' => $reason,
        ]);

        $this->auditLogService->log($actor, $session, 'cancelled', $old, [
            'status' => SessionStatus::Cancelled->value,
            'cancel_reason' => $reason,
        ]);

        return $session->refresh()->load(['teachingAssignment.professor.user', 'teachingAssignment.subject', 'teachingAssignment.schoolClass']);
    }
}
