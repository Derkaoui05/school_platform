<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\CourseSession;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Str;

class AlertService
{
    public function evaluateSessionAlerts(CourseSession $session): int
    {
        $session->loadMissing('teachingAssignment.subject', 'teachingAssignment.professor.user');
        $assignment = $session->teachingAssignment;
        $thresholdHours = (float) Setting::getValue('max_unjustified_hours_per_subject', 6);

        if ($thresholdHours <= 0) {
            return 0;
        }

        $absentStudentIds = AttendanceRecord::query()
            ->where('course_session_id', $session->id)
            ->where('status', AttendanceStatus::Absent->value)
            ->where('is_justified', false)
            ->pluck('student_id')
            ->unique()
            ->all();

        $created = 0;

        foreach ($absentStudentIds as $studentId) {
            $minutes = (int) AttendanceRecord::query()
                ->join('course_sessions', 'course_sessions.id', '=', 'attendance_records.course_session_id')
                ->join('teaching_assignments', 'teaching_assignments.id', '=', 'course_sessions.teaching_assignment_id')
                ->where('attendance_records.student_id', $studentId)
                ->where('attendance_records.status', AttendanceStatus::Absent->value)
                ->where('attendance_records.is_justified', false)
                ->where('teaching_assignments.subject_id', $assignment->subject_id)
                ->sum('course_sessions.duration_minutes');

            $hours = round($minutes / 60, 2);

            if ($hours < $thresholdHours) {
                continue;
            }

            $student = Student::query()->with('user')->find($studentId);
            if (! $student) {
                continue;
            }

            $recipients = User::query()
                ->where('is_active', true)
                ->whereNull('archived_at')
                ->where('role', UserRole::Admin->value)
                ->get();

            if ($assignment->professor?->user) {
                $recipients->push($assignment->professor->user);
            }

            foreach ($recipients->unique('id') as $recipient) {
                $alreadySentToday = $recipient->notifications()
                    ->where('type', 'threshold_alert')
                    ->whereDate('created_at', now()->toDateString())
                    ->where('data->student_id', $student->id)
                    ->where('data->subject_id', $assignment->subject_id)
                    ->exists();

                if ($alreadySentToday) {
                    continue;
                }

                $recipient->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'threshold_alert',
                    'data' => [
                        'student_id' => $student->id,
                        'student_name' => $student->user?->name,
                        'subject_id' => $assignment->subject_id,
                        'subject_name' => $assignment->subject->name,
                        'unjustified_hours' => $hours,
                        'threshold_hours' => $thresholdHours,
                    ],
                ]);
                $created++;
            }
        }

        return $created;
    }
}
