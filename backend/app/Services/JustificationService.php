<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\JustificationStatus;
use App\Models\AttendanceRecord;
use App\Models\Justification;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class JustificationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<int, string>|null  $attendanceRecordIds
     */
    public function submit(
        Student $student,
        string $dateFrom,
        string $dateTo,
        string $reason,
        UploadedFile $file,
        ?array $attendanceRecordIds = null,
        ?User $actor = null,
    ): Justification {
        $path = $file->store('justifications/'.$student->id, 'local');

        return DB::transaction(function () use (
            $student,
            $dateFrom,
            $dateTo,
            $reason,
            $file,
            $path,
            $attendanceRecordIds,
            $actor,
        ): Justification {
            $justification = Justification::query()->create([
                'student_id' => $student->id,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'reason' => $reason,
                'file_path' => $path,
                'file_original_name' => $file->getClientOriginalName(),
                'file_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'status' => JustificationStatus::Pending,
            ]);

            $recordsQuery = AttendanceRecord::query()
                ->where('student_id', $student->id)
                ->whereIn('status', [AttendanceStatus::Absent->value, AttendanceStatus::Late->value]);

            if ($attendanceRecordIds && count($attendanceRecordIds) > 0) {
                $recordsQuery->whereIn('id', $attendanceRecordIds);
            } else {
                $recordsQuery->whereHas('courseSession', fn ($q) => $q
                    ->whereDate('session_date', '>=', $dateFrom)
                    ->whereDate('session_date', '<=', $dateTo));
            }

            $ids = $recordsQuery->pluck('id')->all();
            if ($ids !== []) {
                $justification->attendanceRecords()->sync($ids);
            }

            $this->auditLogService->log($actor, $justification, 'created', null, [
                'student_id' => $student->id,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'linked_records' => count($ids),
            ]);

            return $justification->load(['student.user', 'attendanceRecords.courseSession']);
        });
    }

    public function review(
        Justification $justification,
        JustificationStatus $decision,
        ?string $comment,
        User $reviewer,
    ): Justification {
        if (! in_array($decision, [JustificationStatus::Approved, JustificationStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => [__('La décision doit être approved ou rejected.')],
            ]);
        }

        return DB::transaction(function () use ($justification, $decision, $comment, $reviewer): Justification {
            $oldStatus = $justification->status->value;

            $justification->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'admin_comment' => $comment,
            ]);

            if ($decision === JustificationStatus::Approved) {
                $recordIds = $justification->attendanceRecords()->pluck('attendance_records.id')->all();
                if ($recordIds !== []) {
                    AttendanceRecord::query()
                        ->whereIn('id', $recordIds)
                        ->update(['is_justified' => true]);
                }
            }

            $this->auditLogService->log($reviewer, $justification, 'reviewed', [
                'status' => $oldStatus,
            ], [
                'status' => $decision->value,
                'admin_comment' => $comment,
            ]);

            // Notify the student
            if ($justification->student?->user) {
                $justification->student->user->notifications()->create([
                    'id' => (string) str()->uuid(),
                    'type' => 'justification_reviewed',
                    'data' => [
                        'justification_id' => $justification->id,
                        'status' => $decision->value,
                        'admin_comment' => $comment,
                        'date_from' => $justification->date_from?->toDateString(),
                        'date_to' => $justification->date_to?->toDateString(),
                    ],
                ]);
            }

            return $justification->refresh()->load(['student.user', 'reviewer:id,name,email', 'attendanceRecords']);
        });
    }

    public function fileExists(Justification $justification): bool
    {
        return Storage::disk('local')->exists($justification->file_path);
    }
}
