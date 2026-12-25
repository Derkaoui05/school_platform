<?php

namespace App\Filament\Resources\SchoolClasses;

use App\Filament\Resources\SchoolClasses\Pages\ManageSchoolClasses;
use App\Models\SchoolClass;
use App\Services\SchoolClassService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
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

    protected static ?string $navigationLabel = 'Classes';

    protected static ?string $modelLabel = 'classe';

    protected static ?string $pluralModelLabel = 'classes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('academic_year_id')
                ->label('Année scolaire')
                ->relationship('academicYear', 'name')
                ->required(),
            TextInput::make('name')->label('Nom')->required()->maxLength(80),
            TextInput::make('level')->label('Niveau')->maxLength(60),
            TextInput::make('capacity')->label('Capacité')->numeric()->minValue(1)->maxValue(500),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Classe')->searchable()->sortable(),
                TextColumn::make('level')->label('Niveau')->searchable(),
                TextColumn::make('academicYear.name')->label('Année')->sortable(),
                TextColumn::make('capacity')->label('Capacité'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivée' : 'Active')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                SelectFilter::make('academic_year_id')->label('Année')->relationship('academicYear', 'name'),
                TernaryFilter::make('archived_at')->label('Archivée')->nullable(),
            ])
            ->recordActions([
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
