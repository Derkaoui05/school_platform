<?php

namespace App\Policies;

use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isProfessor();
    }

    public function view(User $user, $student): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $student->user_id === $user->id;
        }

        if ($user->isProfessor() && $user->professor) {
            $classIds = $user->professor->teachingAssignments()
                ->notArchived()
                ->pluck('school_class_id');

            return $student->enrollments()
                ->whereIn('school_class_id', $classIds)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, $student): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, $student): bool
    {
        return false; // Archive only, never hard-delete
    }

    public function archive(User $user, $student): bool
    {
        return $user->isAdmin();
    }
}
