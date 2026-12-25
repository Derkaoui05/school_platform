<?php

namespace App\Filament\Widgets;

use App\Enums\AttendanceStatus;
use App\Enums\JustificationStatus;
use App\Models\AttendanceRecord;
use App\Models\CourseSession;
use App\Models\Justification;
use App\Models\SchoolClass;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AbsenceStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalRecords = AttendanceRecord::query()->count();
        $absentCount = AttendanceRecord::query()->where('status', AttendanceStatus::Absent->value)->count();
        $rate = $totalRecords > 0 ? round(($absentCount / $totalRecords) * 100, 1) : 0;

        return [
            Stat::make('Étudiants actifs', Student::query()->notArchived()->count()),
            Stat::make('Classes actives', SchoolClass::query()->notArchived()->count()),
            Stat::make('Taux d’absence', "{$rate}%"),
            Stat::make('Justificatifs en attente', Justification::query()->where('status', JustificationStatus::Pending->value)->count()),
            Stat::make('Séances aujourd’hui', CourseSession::query()->whereDate('session_date', now()->toDateString())->count()),
        ];
    }
}
