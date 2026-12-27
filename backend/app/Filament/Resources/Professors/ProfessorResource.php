<?php

namespace App\Filament\Resources\Professors;

use App\Filament\Resources\Professors\Pages\ManageProfessors;
use App\Models\Professor;
use App\Services\AcademicStructureService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProfessorResource extends Resource
{
    protected static ?string $model = Professor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Professeurs';

    protected static ?string $modelLabel = 'professeur';

    protected static ?string $pluralModelLabel = 'professeurs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('Compte utilisateur')
                ->relationship('user', 'email')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('employee_code')->label('Matricule')->required()->maxLength(50)->unique(ignoreRecord: true),
            TextInput::make('specialty')->label('Spécialité')->maxLength(120),
            TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_code')->label('Matricule')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('user.email')->label('Email')->searchable(),
                TextColumn::make('user.cin')->label('CIN')->searchable(),
                TextColumn::make('user.birth_date')->label('Naissance')->date('d/m/Y'),
                TextColumn::make('specialty')->label('Spécialité')->searchable(),
                TextColumn::make('user.phone')->label('Téléphone'),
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
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (Professor $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn (Professor $record) => app(AcademicStructureService::class)->archiveProfessor($record, auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProfessors::route('/'),
        ];
    }
}
