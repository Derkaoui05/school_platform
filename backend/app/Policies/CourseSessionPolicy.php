<?php

namespace App\Policies;

use App\Enums\SessionStatus;
use App\Models\CourseSession;
use App\Models\Setting;
use App\Models\User;

class CourseSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isProfessor();
    }

    public function view(User $user, CourseSession $session): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isProfessor() && $user->professor) {
            return $session->teachingAssignment?->professor_id === $user->professor->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function cancel(User $user, CourseSession $session): bool
    {
        return $user->isAdmin();
    }

    public function takeAttendance(User $user, CourseSession $session): bool
    {
        if ($session->status === SessionStatus::Cancelled) {
            return false;
        }

        if ($session->session_date && $session->session_date->isFuture()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isProfessor() || ! $user->professor) {
            return false;
        }

        if ($session->teachingAssignment?->professor_id !== $user->professor->id) {
            return false;
        }

        if ($session->submitted_at === null) {
            return true;
        }

        $windowHours = (int) Setting::getValue('attendance_edit_window_hours', 48);

        return $session->submitted_at->copy()->addHours($windowHours)->isFuture();
    }
}
