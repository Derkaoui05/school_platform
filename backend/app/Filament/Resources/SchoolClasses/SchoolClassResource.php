<?php

namespace App\Filament\Resources\SchoolClasses;

use App\Filament\Resources\SchoolClasses\Pages\ManageSchoolClasses;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Services\ReportExportService;
use App\Services\SchoolClassService;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SchoolClassResource extends Resource
{
    protected static ?string $model = SchoolClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'Groupes / Classes';

    protected static ?string $modelLabel = 'classe';

    protected static ?string $pluralModelLabel = 'groupes / classes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_year_id')
                ->label('Année scolaire')
                ->relationship('academicYear', 'name')
                ->required(),
            Select::make('program_id')
                ->label('Filière / Programme')
                ->options(fn () => Program::query()->notArchived()->pluck('name', 'id'))
                ->searchable()
                ->preload(),
            TextInput::make('name')->label('Nom du groupe (ex: DEV-101)')->required()->maxLength(80),
            TextInput::make('level')->label('Niveau')->maxLength(60),
            TextInput::make('capacity')->label('Capacité')->numeric()->minValue(1)->maxValue(500),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Groupe')->searchable()->sortable(),
                TextColumn::make('program.name')->label('Filière')->badge()->color('primary')->searchable(),
                TextColumn::make('level')->label('Niveau')->searchable(),
                TextColumn::make('academicYear.name')->label('Année')->sortable(),
                TextColumn::make('capacity')->label('Capacité'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivée' : 'Active')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                SelectFilter::make('program_id')->label('Filière')->relationship('program', 'name'),
                SelectFilter::make('academic_year_id')->label('Année')->relationship('academicYear', 'name'),
                TernaryFilter::make('archived_at')->label('Archivée')->nullable(),
            ])
            ->recordActions([
                Action::make('fiche_presence')
                    ->label('Fiche de présence')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('primary')
                    ->schema([
                        TextInput::make('module_name')->label('Module')->maxLength(150),
                        TextInput::make('professor_name')->label('Professeur')->maxLength(150),
                        DatePicker::make('session_date')->label('Date')->default(now()),
                        TextInput::make('time_slot')->label('Horaire (ex: 08:30 – 10:30)')->maxLength(50),
                        TextInput::make('room')->label('Salle')->maxLength(60),
                    ])
                    ->action(function (SchoolClass $record, array $data) {
                        return app(ReportExportService::class)->exportFichePresencePdf($record, $data);
                    }),
                EditAction::make(),
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (SchoolClass $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (SchoolClass $record) => app(SchoolClassService::class)->archive($record, auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchoolClasses::route('/'),
        ];
    }
}
