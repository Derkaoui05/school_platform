<?php

namespace App\Filament\Resources\Programs;

use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Filières / Programmes';

    protected static ?string $modelLabel = 'filière';

    protected static ?string $pluralModelLabel = 'filières / programmes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Code (ex: DEV, BUS, TLM)')->required()->maxLength(30)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nom de la filière')->required()->maxLength(150),
            TextInput::make('level')->label('Niveau (ex: Technicien Spécialisé)')->maxLength(80),
            TextInput::make('duration_years')->label('Durée (années)')->numeric()->default(2)->minValue(1)->maxValue(6),
            Textarea::make('description')->label('Description')->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->sortable()->badge()->color('primary'),
                TextColumn::make('name')->label('Filière')->searchable()->sortable(),
                TextColumn::make('level')->label('Niveau')->searchable(),
                TextColumn::make('duration_years')->label('Durée (ans)'),
                TextColumn::make('modules_count')->label('Modules')->counts('modules'),
                TextColumn::make('school_classes_count')->label('Groupes')->counts('schoolClasses'),
                TextColumn::make('archived_at')->label('Statut')
                    ->formatStateUsing(fn ($state) => $state ? 'Archivée' : 'Active')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success'),
            ])
            ->filters([
                TernaryFilter::make('archived_at')->label('Archivée')->nullable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (Program $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (Program $record) => $record->archive()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePrograms::route('/'),
        ];
    }
}
