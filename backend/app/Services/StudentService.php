<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly EnrollmentService $enrollmentService,
    ) {}

    public function create(array $data, ?User $actor = null): Student
    {
        return DB::transaction(function () use ($data, $actor): Student {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'birth_date' => $data['birth_date'] ?? null,
                'cin' => $data['cin'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password'] ?? Str::random(16)),
                'role' => UserRole::Student,
                'locale' => $data['locale'] ?? 'fr',
                'is_active' => $data['is_active'] ?? true,
            ]);

            $student = Student::query()->create([
                'user_id' => $user->id,
                'student_code' => $data['student_code'],
                'birth_date' => $data['birth_date'] ?? null,
                'phone' => $data['phone'] ?? null,
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_phone' => $data['guardian_phone'] ?? null,
            ]);

            if (! empty($data['school_class_id'])) {
                $this->enrollmentService->enroll(
                    $student,
                    $data['school_class_id'],
                    $data['started_at'] ?? now()->toDateString(),
                    $actor,
                );
            }

            $this->auditLogService->log($actor, $student, 'created', null, [
                'student_code' => $student->student_code,
                'email' => $user->email,
                'name' => $user->name,
            ]);

            return $student->load(['user', 'activeEnrollment.schoolClass']);
        });
    }

    public function update(Student $student, array $data, ?User $actor = null): Student
    {
        return DB::transaction(function () use ($student, $data, $actor): Student {
            $old = [
                'name' => $student->user?->name,
                'email' => $student->user?->email,
                'student_code' => $student->student_code,
                'phone' => $student->phone,
            ];

            $userUpdates = array_filter([
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'cin' => $data['cin'] ?? null,
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'] ?? null,
            ], static fn ($v) => $v !== null);

            if (array_key_exists('is_active', $data)) {
                $userUpdates['is_active'] = (bool) $data['is_active'];
            }

            if ($userUpdates !== [] && $student->user) {
                $student->user->update($userUpdates);
            }

            $studentUpdates = array_filter([
                'student_code' => $data['student_code'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'phone' => $data['phone'] ?? null,
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_phone' => $data['guardian_phone'] ?? null,
            ], static fn ($v) => $v !== null);

            if ($studentUpdates !== []) {
                $student->update($studentUpdates);
            }

            $student->refresh()->load(['user', 'activeEnrollment.schoolClass']);

            $this->auditLogService->log($actor, $student, 'updated', $old, [
                'name' => $student->user?->name,
                'email' => $student->user?->email,
                'student_code' => $student->student_code,
                'phone' => $student->phone,
            ]);

            return $student;
        });
    }

    public function archive(Student $student, ?User $actor = null): Student
    {
        return DB::transaction(function () use ($student, $actor): Student {
            $student->archive();
            $student->user?->forceFill(['is_active' => false, 'archived_at' => now()])->save();

            $this->auditLogService->log($actor, $student, 'archived', null, [
                'archived_at' => $student->archived_at?->toIso8601String(),
            ]);

            return $student->refresh()->load(['user', 'activeEnrollment.schoolClass']);
        });
    }
}
