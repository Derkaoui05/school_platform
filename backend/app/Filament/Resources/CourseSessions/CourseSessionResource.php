<?php

namespace App\Filament\Resources\CourseSessions;

use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Filament\Resources\CourseSessions\Pages\ManageCourseSessions;
use App\Models\CourseSession;
use App\Models\TeachingAssignment;
use App\Services\CourseSessionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CourseSessionResource extends Resource
{
    protected static ?string $model = CourseSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Séances';

    protected static ?string $modelLabel = 'séance';

    protected static ?string $pluralModelLabel = 'séances';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('teaching_assignment_id')
                ->label('Affectation')
                ->options(fn () => TeachingAssignment::query()
                    ->with(['schoolClass', 'subject', 'professor.user'])
                    ->get()
                    ->mapWithKeys(fn ($a) => [
                        $a->id => "{$a->schoolClass?->name} — {$a->subject?->name} ({$a->professor?->user?->name})",
                    ]))
                ->required(),
            DatePicker::make('session_date')->label('Date')->required(),
            TimePicker::make('start_time')->label('Début')->seconds(false)->required(),
            TimePicker::make('end_time')->label('Fin')->seconds(false)->required(),
            TextInput::make('duration_minutes')->label('Durée (min)')->numeric()->default(60)->required(),
            TextInput::make('room')->label('Salle')->maxLength(60),
            Select::make('type')->label('Type')->options([
                SessionType::Regular->value => 'Régulière',
                SessionType::Makeup->value => 'Rattrapage',
            ])->default(SessionType::Makeup->value),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session_date')->label('Date')->date()->sortable(),
                TextColumn::make('start_time')->label('Début')->time('H:i'),
                TextColumn::make('end_time')->label('Fin')->time('H:i'),
                TextColumn::make('teachingAssignment.schoolClass.name')->label('Classe')->badge()->color('info'),
                TextColumn::make('teachingAssignment.subject.name')->label('Matière'),
                TextColumn::make('type')->label('Type')->badge(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->color(fn (SessionStatus $state) => match ($state) {
                        SessionStatus::Submitted => 'success',
                        SessionStatus::InProgress => 'warning',
                        SessionStatus::Cancelled => 'danger',
                        default => 'info',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options([
                    'scheduled' => 'Planifiée',
                    'in_progress' => 'En cours',
                    'submitted' => 'Soumise',
                    'cancelled' => 'Annulée',
                ]),
            ])
            ->recordActions([
                Action::make('fill_attendance')
                    ->label('Saisir l’appel')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('primary')
                    ->visible(fn (CourseSession $record) => $record->status !== SessionStatus::Cancelled)
                    ->url(fn (CourseSession $record) => rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/')."/professor/sessions/{$record->id}/attendance")
                    ->openUrlInNewTab(),
                Action::make('cancel')
                    ->label('Annuler')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (CourseSession $record) => in_array($record->status, [SessionStatus::Scheduled, SessionStatus::InProgress], true))
                    ->schema([
                        TextInput::make('cancel_reason')->label('Motif')->required()->maxLength(255),
                    ])
                    ->action(function (CourseSession $record, array $data): void {
                        app(CourseSessionService::class)->cancel($record, $data['cancel_reason'], auth()->user());
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCourseSessions::route('/'),
        ];
    }
}
