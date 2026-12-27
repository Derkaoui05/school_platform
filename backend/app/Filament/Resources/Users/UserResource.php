<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Utilisateurs';

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'utilisateurs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom complet')->required()->maxLength(255),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('cin')->label('CIN')->maxLength(30)->unique(ignoreRecord: true),
            DatePicker::make('birth_date')->label('Date de naissance'),
            TextInput::make('phone')->label('Téléphone')->tel()->maxLength(30),
            Select::make('role')->label('Rôle')->options([
                UserRole::Admin->value => 'Administrateur',
                UserRole::Professor->value => 'Professeur',
                UserRole::Student->value => 'Étudiant',
            ])->required(),
            Select::make('locale')->label('Langue')->options([
                'fr' => 'Français',
                'en' => 'English',
                'ar' => 'العربية',
            ])->default('fr'),
            TextInput::make('password')
                ->label('Mot de passe')
                ->password()
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->required(fn (string $operation): bool => $operation === 'create')
                ->minLength(8),
            Toggle::make('is_active')->label('Compte actif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('cin')->label('CIN')->searchable(),
                TextColumn::make('birth_date')->label('Naissance')->date('d/m/Y'),
                TextColumn::make('phone')->label('Téléphone')->searchable(),
                TextColumn::make('role')->label('Rôle')->badge()
                    ->color(fn (UserRole $state) => match ($state) {
                        UserRole::Admin => 'danger',
                        UserRole::Professor => 'info',
                        UserRole::Student => 'success',
                    }),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rôle')->options([
                    'admin' => 'Administrateur',
                    'professor' => 'Professeur',
                    'student' => 'Étudiant',
                ]),
                TernaryFilter::make('is_active')->label('Actif'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('archive')
                    ->label('Archiver')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->visible(fn (User $record) => ! $record->isArchived())
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->forceFill(['is_active' => false, 'archived_at' => now()])->save();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
