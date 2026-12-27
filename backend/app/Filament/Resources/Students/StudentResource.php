<?php

namespace App\Filament\Resources\Students;

use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Services\StudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Étudiants';

    protected static ?string $modelLabel = 'étudiant';

    protected static ?string $pluralModelLabel = 'étudiants';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Compte utilisateur')
                ->relationship('user', 'email')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('student_code')->label('Code étudiant')->required()->maxLength(50)->unique(ignoreRecord: true),
            DatePicker::make('birth_date')->label('Date de naissance'),
            TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30),
            TextInput::make('guardian_name')->label('Nom du tuteur')->maxLength(120),
            TextInput::make('guardian_phone')->label('Tél. tuteur')->tel()->maxLength(30),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student_code')->label('Code')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Email')->searchable(),
                TextColumn::make('user.cin')->label('CIN')->searchable(),
                TextColumn::make('user.birth_date')->label('Naissance')->date('d/m/Y'),
                TextColumn::make('user.phone')->label('Tél.')->searchable(),
                TextColumn::make('activeEnrollment.schoolClass.name')->label('Classe active')->badge()->color('info'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivé' : 'Actif')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                TernaryFilter::make('archived_at')->label('Archivé')->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('transfer')
                    ->label('Transférer')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('warning')
                    ->visible(fn (Student $record) => ! $record->isArchived())
                    ->schema([
                        Select::make('school_class_id')
                            ->label('Nouvelle classe')
                            ->options(fn () => SchoolClass::query()->notArchived()->pluck('name', 'id'))
                            ->required(),
                        TextInput::make('reason')->label('Motif')->maxLength(255),
                    ])
                    ->action(function (Student $record, array $data): void {
                        app(EnrollmentService::class)->transfer(
                            $record,
                            $data['school_class_id'],
                            now()->toDateString(),
                            $data['reason'] ?? null,
                            auth()->user(),
                        );
                    }),
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (Student $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (Student $record) => app(StudentService::class)->archive($record, auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
        ];
    }
}
