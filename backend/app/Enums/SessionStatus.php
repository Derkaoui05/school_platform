<?php

namespace App\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Planifiée',
            self::InProgress => 'En cours',
            self::Submitted => 'Soumise',
            self::Cancelled => 'Annulée',
        };
    }
}
