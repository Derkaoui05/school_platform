<?php

namespace App\Filament\Resources\AcademicYears;

use App\Filament\Resources\AcademicYears\Pages\ManageAcademicYears;
use App\Models\AcademicYear;
use App\Services\AcademicStructureService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $navigationLabel = 'Années scolaires';

    protected static ?string $modelLabel = 'année scolaire';

    protected static ?string $pluralModelLabel = 'années scolaires';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom (ex: 2026-2027)')->required()->maxLength(50)->unique(ignoreRecord: true),
            DatePicker::make('start_date')->label('Date de début')->required(),
            DatePicker::make('end_date')->label('Date de fin')->required()->after('start_date'),
            Toggle::make('is_current')->label('Année en cours'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('start_date')->label('Début')->date()->sortable(),
                TextColumn::make('end_date')->label('Fin')->date()->sortable(),
                IconColumn::make('is_current')->label('En cours')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('set_current')
                    ->label('Définir active')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (AcademicYear $record) => ! $record->is_current)
                    ->action(fn (AcademicYear $record) => app(AcademicStructureService::class)->setCurrentAcademicYear($record, auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAcademicYears::route('/'),
        ];
    }
}
