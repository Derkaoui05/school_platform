<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $title = 'Paramètres et seuils d’alerte';

    protected string $view = 'filament.pages.settings';

    public int $attendanceEditWindowHours = 48;

    public float $maxUnjustifiedHoursPerSubject = 6;

    public float $maxAbsenceRatePercent = 15;

    public int $lateToAbsenceRatio = 0;

    public function mount(): void
    {
        $this->attendanceEditWindowHours = (int) Setting::getValue('attendance_edit_window_hours', 48);
        $this->maxUnjustifiedHoursPerSubject = (float) Setting::getValue('max_unjustified_hours_per_subject', 6);
        $this->maxAbsenceRatePercent = (float) Setting::getValue('max_absence_rate_percent', 15);
        $this->lateToAbsenceRatio = (int) Setting::getValue('late_to_absence_ratio', 0);
    }

    public function save(): void
    {
        Setting::setValue('attendance_edit_window_hours', $this->attendanceEditWindowHours);
        Setting::setValue('max_unjustified_hours_per_subject', $this->maxUnjustifiedHoursPerSubject);
        Setting::setValue('max_absence_rate_percent', $this->maxAbsenceRatePercent);
        Setting::setValue('late_to_absence_ratio', $this->lateToAbsenceRatio);

        Notification::make()
            ->title('Paramètres enregistrés avec succès.')
            ->success()
            ->send();
    }
}
