<?php

namespace App\Filament\Resources\TeachingAssignments;

use App\Filament\Resources\TeachingAssignments\Pages\ManageTeachingAssignments;
use App\Models\Professor;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TeachingAssignmentResource extends Resource
{
    protected static ?string $model = TeachingAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Affectations';

    protected static ?string $modelLabel = 'affectation';

    protected static ?string $pluralModelLabel = 'affectations';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_year_id')
                ->label('Année scolaire')
                ->relationship('academicYear', 'name')
                ->required(),
            Select::make('professor_id')
                ->label('Professeur')
                ->options(fn () => Professor::query()->with('user')->get()->pluck('user.name', 'id'))
                ->searchable()
                ->required(),
            Select::make('subject_id')
                ->label('Matière')
                ->options(fn () => Subject::query()->notArchived()->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('school_class_id')
                ->label('Classe')
                ->options(fn () => SchoolClass::query()->notArchived()->pluck('name', 'id'))
                ->searchable()
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('academicYear.name')->label('Année')->sortable(),
                TextColumn::make('professor.user.name')->label('Professeur')->searchable(),
                TextColumn::make('subject.name')->label('Matière')->searchable(),
                TextColumn::make('schoolClass.name')->label('Classe')->searchable()->badge()->color('info'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivée' : 'Active')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                TernaryFilter::make('archived_at')->label('Archivée')->nullable(),
            ])
            ->recordActions([
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (TeachingAssignment $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (TeachingAssignment $record) => $record->archive()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTeachingAssignments::route('/'),
        ];
    }
}
