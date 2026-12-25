<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JustificationStatus;
use App\Models\AttendanceRecord;
use App\Models\CourseSession;
use App\Models\Justification;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function overview(User $user): array
    {
        if ($user->isStudent() && $user->student) {
            $base = AttendanceRecord::query()
                ->join('course_sessions', 'course_sessions.id', '=', 'attendance_records.course_session_id')
                ->where('attendance_records.student_id', $user->student->id);

            $absentMinutes = (int) (clone $base)
                ->where('attendance_records.status', AttendanceStatus::Absent->value)
                ->sum('course_sessions.duration_minutes');

            $unjustifiedMinutes = (int) (clone $base)
                ->where('attendance_records.status', AttendanceStatus::Absent->value)
                ->where('attendance_records.is_justified', false)
                ->sum('course_sessions.duration_minutes');

            $lateCount = (int) (clone $base)
                ->where('attendance_records.status', AttendanceStatus::Late->value)
                ->count();

            $pendingJustifications = Justification::query()
                ->where('student_id', $user->student->id)
                ->where('status', JustificationStatus::Pending->value)
                ->count();

            return [
                'role' => 'student',
                'total_absence_hours' => round($absentMinutes / 60, 2),
                'unjustified_absence_hours' => round($unjustifiedMinutes / 60, 2),
                'late_count' => $lateCount,
                'pending_justifications' => $pendingJustifications,
            ];
        }

        $recordsQuery = AttendanceRecord::query()
            ->join('course_sessions', 'course_sessions.id', '=', 'attendance_records.course_session_id')
            ->join('teaching_assignments', 'teaching_assignments.id', '=', 'course_sessions.teaching_assignment_id');

        if ($user->isProfessor() && $user->professor) {
            $recordsQuery->where('teaching_assignments.professor_id', $user->professor->id);
        }

        $totalRecords = (clone $recordsQuery)->count();
        $absentCount = (clone $recordsQuery)->where('attendance_records.status', AttendanceStatus::Absent->value)->count();
        $lateCount = (clone $recordsQuery)->where('attendance_records.status', AttendanceStatus::Late->value)->count();
        $absentMinutes = (int) (clone $recordsQuery)->where('attendance_records.status', AttendanceStatus::Absent->value)->sum('course_sessions.duration_minutes');
        $unjustifiedMinutes = (int) (clone $recordsQuery)
            ->where('attendance_records.status', AttendanceStatus::Absent->value)
            ->where('attendance_records.is_justified', false)
            ->sum('course_sessions.duration_minutes');

        $payload = [
            'role' => $user->role->value,
            'total_records' => $totalRecords,
            'absent_count' => $absentCount,
            'late_count' => $lateCount,
            'total_absence_hours' => round($absentMinutes / 60, 2),
            'unjustified_absence_hours' => round($unjustifiedMinutes / 60, 2),
            'absence_rate_percent' => $totalRecords > 0 ? round(($absentCount / $totalRecords) * 100, 2) : 0.0,
        ];

        if ($user->isAdmin()) {
            $payload['active_students'] = Student::query()->notArchived()->count();
            $payload['active_classes'] = SchoolClass::query()->notArchived()->count();
            $payload['pending_justifications'] = Justification::query()
                ->where('status', JustificationStatus::Pending->value)
                ->count();
            $payload['sessions_today'] = CourseSession::query()
                ->whereDate('session_date', now()->toDateString())
                ->count();
        }

        return $payload;
    }

    public function absenceRates(User $user, string $groupBy = 'class', array $filters = []): array
    {
        $query = AttendanceRecord::query()
            ->join('course_sessions', 'course_sessions.id', '=', 'attendance_records.course_session_id')
            ->join('teaching_assignments', 'teaching_assignments.id', '=', 'course_sessions.teaching_assignment_id');

        if ($user->isProfessor() && $user->professor) {
            $query->where('teaching_assignments.professor_id', $user->professor->id);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('course_sessions.session_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('course_sessions.session_date', '<=', $filters['to']);
        }
        if (! empty($filters['class_id'])) {
            $query->where('teaching_assignments.school_class_id', $filters['class_id']);
        }
        if (! empty($filters['subject_id'])) {
            $query->where('teaching_assignments.subject_id', $filters['subject_id']);
        }

        [$groupColumn, $labelSelect, $joinCallback] = match ($groupBy) {
            'subject' => [
                'teaching_assignments.subject_id',
                'subjects.name as label',
                fn ($q) => $q->join('subjects', 'subjects.id', '=', 'teaching_assignments.subject_id'),
            ],
            'student' => [
                'attendance_records.student_id',
                'users.name as label',
                fn ($q) => $q
                    ->join('students', 'students.id', '=', 'attendance_records.student_id')
                    ->join('users', 'users.id', '=', 'students.user_id'),
            ],
            default => [
                'teaching_assignments.school_class_id',
                'school_classes.name as label',
                fn ($q) => $q->join('school_classes', 'school_classes.id', '=', 'teaching_assignments.school_class_id'),
            ],
        };

        $joinCallback($query);

        $rows = $query
            ->select([
                DB::raw("{$groupColumn} as group_id"),
                DB::raw($labelSelect),
                DB::raw('COUNT(*) as total_records'),
                DB::raw("SUM(CASE WHEN attendance_records.status = 'absent' THEN 1 ELSE 0 END) as absent_count"),
                DB::raw("SUM(CASE WHEN attendance_records.status = 'absent' THEN course_sessions.duration_minutes ELSE 0 END) as absent_minutes"),
                DB::raw("SUM(CASE WHEN attendance_records.status = 'absent' AND attendance_records.is_justified = 0 THEN course_sessions.duration_minutes ELSE 0 END) as unjustified_minutes"),
            ])
            ->groupBy($groupColumn, DB::raw(match ($groupBy) {
                'subject' => 'subjects.name',
                'student' => 'users.name',
                default => 'school_classes.name',
            }))
            ->orderByDesc('absent_minutes')
            ->get();

        return $rows->map(fn ($row) => [
            'id' => $row->group_id,
            'label' => $row->label,
            'total_records' => (int) $row->total_records,
            'absent_count' => (int) $row->absent_count,
            'absence_hours' => round(((int) $row->absent_minutes) / 60, 2),
            'unjustified_hours' => round(((int) $row->unjustified_minutes) / 60, 2),
            'absence_rate_percent' => ((int) $row->total_records) > 0
                ? round(((int) $row->absent_count / (int) $row->total_records) * 100, 2)
                : 0.0,
        ])->all();
    }

    public function trends(User $user, array $filters = []): array
    {
        $query = AttendanceRecord::query()
            ->join('course_sessions', 'course_sessions.id', '=', 'attendance_records.course_session_id')
            ->join('teaching_assignments', 'teaching_assignments.id', '=', 'course_sessions.teaching_assignment_id')
            ->where('attendance_records.status', AttendanceStatus::Absent->value);

        if ($user->isProfessor() && $user->professor) {
            $query->where('teaching_assignments.professor_id', $user->professor->id);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('course_sessions.session_date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('course_sessions.session_date', '<=', $filters['to']);
        }

        $rows = $query
            ->select([
                'course_sessions.session_date as date',
                DB::raw('COUNT(*) as absent_count'),
                DB::raw('SUM(course_sessions.duration_minutes) as absent_minutes'),
            ])
            ->groupBy('course_sessions.session_date')
            ->orderBy('course_sessions.session_date')
            ->get();

        return $rows->map(fn ($row) => [
            'date' => (string) $row->date,
            'absent_count' => (int) $row->absent_count,
            'absence_hours' => round(((int) $row->absent_minutes) / 60, 2),
        ])->all();
    }
}
