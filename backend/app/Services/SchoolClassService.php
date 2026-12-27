<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(array $data, ?User $actor = null): SchoolClass
    {
        $class = SchoolClass::query()->create([
            'academic_year_id' => $data['academic_year_id'],
            'program_id' => $data['program_id'] ?? null,
            'name' => $data['name'],
            'level' => $data['level'] ?? null,
            'capacity' => $data['capacity'] ?? null,
        ]);

        $this->auditLogService->log($actor, $class, 'created', null, [
            'name' => $class->name,
            'academic_year_id' => $class->academic_year_id,
        ]);

        return $class->load('academicYear');
    }

    public function update(SchoolClass $class, array $data, ?User $actor = null): SchoolClass
    {
        $old = [
            'name' => $class->name,
            'level' => $class->level,
            'capacity' => $class->capacity,
        ];

        $class->update(array_filter([
            'program_id' => $data['program_id'] ?? null,
            'name' => $data['name'] ?? null,
            'level' => $data['level'] ?? null,
            'capacity' => $data['capacity'] ?? null,
        ], static fn ($v) => $v !== null));

        $this->auditLogService->log($actor, $class, 'updated', $old, [
            'name' => $class->name,
            'level' => $class->level,
            'capacity' => $class->capacity,
        ]);

        return $class->refresh()->load('academicYear');
    }

    public function archive(SchoolClass $class, ?User $actor = null): SchoolClass
    {
        $class->archive();

        $this->auditLogService->log($actor, $class, 'archived', null, [
            'archived_at' => $class->archived_at?->toIso8601String(),
        ]);

        return $class->refresh()->load('academicYear');
    }
}
