<?php

namespace App\Policies;

use App\Models\Justification;
use App\Models\User;

class JustificationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Justification $justification): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $justification->student?->user_id === $user->id;
        }

        if ($user->isProfessor() && $user->professor) {
            return $justification->attendanceRecords()
                ->whereHas('courseSession.teachingAssignment', fn ($q) => $q->where('professor_id', $user->professor->id))
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    public function review(User $user, Justification $justification): bool
    {
        return $user->isAdmin();
    }

    public function download(User $user, Justification $justification): bool
    {
        return $this->view($user, $justification);
    }
}
