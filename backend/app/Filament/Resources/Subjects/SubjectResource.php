<?php

namespace App\Filament\Resources\Subjects;

use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use App\Models\Program;
use App\Models\Subject;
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

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Modules';

    protected static ?string $modelLabel = 'module';

    protected static ?string $pluralModelLabel = 'modules';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('program_id')
                ->label('Filière / Programme')
                ->options(fn () => Program::query()->notArchived()->pluck('name', 'id'))
                ->searchable()
                ->preload(),
            TextInput::make('code')->label('Code')->required()->maxLength(30)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nom du module')->required()->maxLength(120),
            TextInput::make('default_hours_per_week')->label('Heures / semaine')->numeric()->default(2)->minValue(1)->maxValue(40),
            TextInput::make('semester')->label('Semestre')->numeric()->minValue(1)->maxValue(12),
            TextInput::make('total_hours')->label('Volume horaire total')->numeric()->minValue(1)->maxValue(1000),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name')->label('Module')->searchable()->sortable(),
                TextColumn::make('program.name')->label('Filière')->badge()->color('primary')->searchable(),
                TextColumn::make('default_hours_per_week')->label('H/sem.')->sortable(),
                TextColumn::make('semester')->label('Sem.'),
                TextColumn::make('total_hours')->label('Total (h)'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivé' : 'Actif')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                SelectFilter::make('program_id')->label('Filière')->relationship('program', 'name'),
                TernaryFilter::make('archived_at')->label('Archivé')->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (Subject $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (Subject $record) => $record->archive()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSubjects::route('/'),
        ];
    }
}
