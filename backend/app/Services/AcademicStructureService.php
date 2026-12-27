<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Professor;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcademicStructureService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function setCurrentAcademicYear(AcademicYear $year, ?User $actor = null): AcademicYear
    {
        return DB::transaction(function () use ($year, $actor): AcademicYear {
            AcademicYear::query()->update(['is_current' => false]);
            $year->forceFill(['is_current' => true])->save();

            $this->auditLogService->log($actor, $year, 'set_current', null, [
                'name' => $year->name,
            ]);

            return $year->refresh();
        });
    }

    public function createProfessor(array $data, ?User $actor = null): Professor
    {
        return DB::transaction(function () use ($data, $actor): Professor {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'birth_date' => $data['birth_date'] ?? null,
                'cin' => $data['cin'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password'] ?? Str::random(16)),
                'role' => UserRole::Professor,
                'locale' => $data['locale'] ?? 'fr',
                'is_active' => $data['is_active'] ?? true,
            ]);

            $professor = Professor::query()->create([
                'user_id' => $user->id,
                'employee_code' => $data['employee_code'],
                'phone' => $data['phone'] ?? null,
                'specialty' => $data['specialty'] ?? null,
            ]);

            $this->auditLogService->log($actor, $professor, 'created', null, [
                'employee_code' => $professor->employee_code,
                'email' => $user->email,
            ]);

            return $professor->load('user');
        });
    }

    public function updateProfessor(Professor $professor, array $data, ?User $actor = null): Professor
    {
        return DB::transaction(function () use ($professor, $data, $actor): Professor {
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

            if ($userUpdates !== [] && $professor->user) {
                $professor->user->update($userUpdates);
            }

            $professor->update(array_filter([
                'employee_code' => $data['employee_code'] ?? null,
                'phone' => $data['phone'] ?? null,
                'specialty' => $data['specialty'] ?? null,
            ], static fn ($v) => $v !== null));

            $this->auditLogService->log($actor, $professor, 'updated', null, [
                'employee_code' => $professor->employee_code,
            ]);

            return $professor->refresh()->load('user');
        });
    }

    public function archiveProfessor(Professor $professor, ?User $actor = null): Professor
    {
        $professor->archive();
        $professor->user?->forceFill(['is_active' => false, 'archived_at' => now()])->save();

        $this->auditLogService->log($actor, $professor, 'archived');

        return $professor->refresh()->load('user');
    }

    public function createSubject(array $data, ?User $actor = null): Subject
    {
        $subject = Subject::query()->create([
            'program_id' => $data['program_id'] ?? null,
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'default_hours_per_week' => $data['default_hours_per_week'] ?? 2,
            'semester' => $data['semester'] ?? null,
            'total_hours' => $data['total_hours'] ?? null,
        ]);

        $this->auditLogService->log($actor, $subject, 'created', null, [
            'code' => $subject->code,
            'name' => $subject->name,
            'program_id' => $subject->program_id,
        ]);

        return $subject;
    }

    public function createTeachingAssignment(array $data, ?User $actor = null): TeachingAssignment
    {
        $exists = TeachingAssignment::query()
            ->notArchived()
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('professor_id', $data['professor_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('school_class_id', $data['school_class_id'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'teaching_assignment' => [__('Cette affectation existe déjà pour cette année scolaire.')],
            ]);
        }

        $assignment = TeachingAssignment::query()->create([
            'academic_year_id' => $data['academic_year_id'],
            'professor_id' => $data['professor_id'],
            'subject_id' => $data['subject_id'],
            'school_class_id' => $data['school_class_id'],
        ]);

        $this->auditLogService->log($actor, $assignment, 'created', null, $data);

        return $assignment->load(['academicYear', 'professor.user', 'subject', 'schoolClass']);
    }
}
