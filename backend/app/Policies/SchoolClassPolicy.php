<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isProfessor();
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isProfessor() && $user->professor) {
            return $user->professor->teachingAssignments()
                ->notArchived()
                ->where('school_class_id', $schoolClass->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return false; // Archive only, never hard-delete
    }

    public function archive(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isAdmin();
    }
}
