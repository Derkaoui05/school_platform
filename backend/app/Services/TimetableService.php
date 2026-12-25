<?php

namespace App\Services;

use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Models\CourseSession;
use App\Models\TimetableSlot;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function createSlot(array $data, ?User $actor = null): TimetableSlot
    {
        if ($data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => [__('L’heure de fin doit être postérieure à l’heure de début.')],
            ]);
        }

        $slot = TimetableSlot::query()->create([
            'academic_year_id' => $data['academic_year_id'],
            'teaching_assignment_id' => $data['teaching_assignment_id'],
            'day_of_week' => (int) $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'room' => $data['room'] ?? null,
            'effective_from' => $data['effective_from'],
            'effective_until' => $data['effective_until'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);

        $this->auditLogService->log($actor, $slot, 'created', null, [
            'day_of_week' => $slot->day_of_week,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'room' => $slot->room,
        ]);

        return $slot->load(['teachingAssignment.professor.user', 'teachingAssignment.subject', 'teachingAssignment.schoolClass']);
    }

    public function generateSessions(
        string $fromDate,
        string $toDate,
        ?string $academicYearId = null,
        ?User $actor = null,
    ): array {
        $start = Carbon::parse($fromDate)->startOfDay();
        $end = Carbon::parse($toDate)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'to' => [__('La date de fin doit être postérieure ou égale à la date de début.')],
            ]);
        }

        $slotsQuery = TimetableSlot::query()
            ->where('is_active', true)
            ->whereDate('effective_from', '<=', $end->toDateString())
            ->where(function ($q) use ($start): void {
                $q->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $start->toDateString());
            });

        if ($academicYearId) {
            $slotsQuery->where('academic_year_id', $academicYearId);
        }

        $slots = $slotsQuery->get();
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($slots, $start, $end, &$created, &$skipped): void {
            $period = CarbonPeriod::create($start, $end);

            foreach ($period as $date) {
                /** @var Carbon $date */
                $isoDay = $date->dayOfWeekIso; // 1=Mon .. 7=Sun
                $dateStr = $date->toDateString();

                foreach ($slots as $slot) {
                    if ($slot->day_of_week !== $isoDay) {
                        continue;
                    }

                    if ($date->lt($slot->effective_from->copy()->startOfDay())) {
                        continue;
                    }

                    if ($slot->effective_until && $date->gt($slot->effective_until->copy()->startOfDay())) {
                        continue;
                    }

                    $exists = CourseSession::query()
                        ->where('timetable_slot_id', $slot->id)
                        ->whereDate('session_date', $dateStr)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $duration = $this->calculateDurationMinutes($slot->start_time, $slot->end_time);

                    CourseSession::query()->create([
                        'teaching_assignment_id' => $slot->teaching_assignment_id,
                        'timetable_slot_id' => $slot->id,
                        'session_date' => $dateStr,
                        'start_time' => $slot->start_time,
                        'end_time' => $slot->end_time,
                        'duration_minutes' => $duration,
                        'room' => $slot->room,
                        'type' => SessionType::Regular,
                        'status' => SessionStatus::Scheduled,
                    ]);

                    $created++;
                }
            }
        });

        $this->auditLogService->log($actor, TimetableSlot::class, 'sessions_generated', null, [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'created' => $created,
            'skipped' => $skipped,
        ]);

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    public function calculateDurationMinutes(string $startTime, string $endTime): int
    {
        $start = Carbon::parse('2000-01-01 '.$startTime);
        $end = Carbon::parse('2000-01-01 '.$endTime);

        return (int) max(0, $start->diffInMinutes($end, false));
    }
}
