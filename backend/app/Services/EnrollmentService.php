<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function enroll(
        Student $student,
        string|SchoolClass $schoolClass,
        ?string $startedAt = null,
        ?User $actor = null,
    ): Enrollment {
        $class = $schoolClass instanceof SchoolClass
            ? $schoolClass
            : SchoolClass::query()->findOrFail($schoolClass);

        if ($class->isArchived()) {
            throw ValidationException::withMessages([
                'school_class_id' => [__('Impossible d’inscrire un étudiant dans une classe archivée.')],
            ]);
        }

        $existing = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $class->academic_year_id)
            ->where('status', EnrollmentStatus::Active->value)
            ->whereNull('ended_at')
            ->first();

        if ($existing) {
            if ($existing->school_class_id === $class->id) {
                return $existing;
            }

            throw ValidationException::withMessages([
                'school_class_id' => [__('Cet étudiant est déjà inscrit dans une classe pour cette année scolaire. Utilisez le transfert.')],
            ]);
        }

        return DB::transaction(function () use ($student, $class, $startedAt, $actor): Enrollment {
            $enrollment = Enrollment::query()->create([
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'academic_year_id' => $class->academic_year_id,
                'started_at' => $startedAt ?? now()->toDateString(),
                'status' => EnrollmentStatus::Active,
            ]);

            $this->auditLogService->log($actor, $enrollment, 'created', null, [
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'started_at' => $enrollment->started_at?->toDateString(),
            ]);

            return $enrollment->load(['schoolClass', 'student.user']);
        });
    }

    public function transfer(
        Student $student,
        string|SchoolClass $targetClass,
        ?string $effectiveDate = null,
        ?string $reason = null,
        ?User $actor = null,
    ): Enrollment {
        $destination = $targetClass instanceof SchoolClass
            ? $targetClass
            : SchoolClass::query()->findOrFail($targetClass);

        if ($destination->isArchived()) {
            throw ValidationException::withMessages([
                'school_class_id' => [__('Impossible de transférer vers une classe archivée.')],
            ]);
        }

        $date = $effectiveDate ?? now()->toDateString();

        return DB::transaction(function () use ($student, $destination, $date, $reason, $actor): Enrollment {
            $current = Enrollment::query()
                ->where('student_id', $student->id)
                ->where('academic_year_id', $destination->academic_year_id)
                ->where('status', EnrollmentStatus::Active->value)
                ->whereNull('ended_at')
                ->first();

            if ($current && $current->school_class_id === $destination->id) {
                throw ValidationException::withMessages([
                    'school_class_id' => [__('L’étudiant appartient déjà à cette classe.')],
                ]);
            }

            $oldClassId = null;
            if ($current) {
                $oldClassId = $current->school_class_id;
                $current->update([
                    'ended_at' => $date,
                    'status' => EnrollmentStatus::Transferred,
                    'transfer_reason' => $reason,
                ]);
            }

            $next = Enrollment::query()->create([
                'student_id' => $student->id,
                'school_class_id' => $destination->id,
                'academic_year_id' => $destination->academic_year_id,
                'started_at' => $date,
                'status' => EnrollmentStatus::Active,
                'transfer_reason' => $reason,
            ]);

            $this->auditLogService->log($actor, $next, 'transferred', [
                'school_class_id' => $oldClassId,
            ], [
                'school_class_id' => $destination->id,
                'effective_date' => $date,
                'reason' => $reason,
            ]);

            return $next->load(['schoolClass', 'student.user']);
        });
    }
}
