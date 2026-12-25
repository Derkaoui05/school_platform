<?php

namespace App\Filament\Resources\TimetableSlots;

use App\Filament\Resources\TimetableSlots\Pages\ManageTimetableSlots;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Services\TimetableService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimetableSlotResource extends Resource
{
    protected static ?string $model = TimetableSlot::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Emploi du temps';

    protected static ?string $modelLabel = 'créneau';

    protected static ?string $pluralModelLabel = 'emploi du temps';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_year_id')
                ->label('Année scolaire')
                ->relationship('academicYear', 'name')
                ->required(),
            Select::make('teaching_assignment_id')
                ->label('Affectation')
                ->options(fn () => TeachingAssignment::query()
                    ->with(['schoolClass', 'subject', 'professor.user'])
                    ->get()
                    ->mapWithKeys(fn ($a) => [
                        $a->id => "{$a->schoolClass?->name} — {$a->subject?->name} ({$a->professor?->user?->name})",
                    ]))
                ->searchable()
                ->required(),
            Select::make('day_of_week')
                ->label('Jour')
                ->options([
                    1 => 'Lundi',
                    2 => 'Mardi',
                    3 => 'Mercredi',
                    4 => 'Jeudi',
                    5 => 'Vendredi',
                    6 => 'Samedi',
                    7 => 'Dimanche',
                ])
                ->required(),
            TimePicker::make('start_time')->label('Début')->seconds(false)->required(),
            TimePicker::make('end_time')->label('Fin')->seconds(false)->required(),
            TextInput::make('room')->label('Salle')->maxLength(60),
            DatePicker::make('effective_from')->label('Effectif du')->required(),
            DatePicker::make('effective_until')->label('Effectif au'),
            Toggle::make('is_active')->label('Actif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day_of_week')->label('Jour')
                    ->formatStateUsing(fn ($state) => [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'][$state] ?? $state)
                    ->sortable(),
                TextColumn::make('start_time')->label('Début')->time('H:i'),
                TextColumn::make('end_time')->label('Fin')->time('H:i'),
                TextColumn::make('teachingAssignment.schoolClass.name')->label('Classe')->badge()->color('info'),
                TextColumn::make('teachingAssignment.subject.name')->label('Matière'),
                TextColumn::make('teachingAssignment.professor.user.name')->label('Professeur'),
                TextColumn::make('room')->label('Salle'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->headerActions([
                Action::make('generate_sessions')
                    ->label('Générer des séances')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('primary')
                    ->schema([
                        DatePicker::make('from')->label('Du')->required()->default(now()),
                        DatePicker::make('to')->label('Au')->required()->default(now()->addDays(14)),
                    ])
                    ->action(function (array $data): void {
                        $result = app(TimetableService::class)->generateSessions(
                            $data['from'],
                            $data['to'],
                            null,
                            auth()->user(),
                        );
                        Notification::make()
                            ->title("Séances générées : {$result['created']} créée(s), {$result['skipped']} ignorée(s)")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTimetableSlots::route('/'),
        ];
    }
}
