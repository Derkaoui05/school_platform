<?php

namespace App\Filament\Resources\Justifications;

use App\Enums\JustificationStatus;
use App\Filament\Resources\Justifications\Pages\ManageJustifications;
use App\Models\Justification;
use App\Services\JustificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JustificationResource extends Resource
{
    protected static ?string $model = Justification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $navigationLabel = 'Justificatifs';

    protected static ?string $modelLabel = 'justificatif';

    protected static ?string $pluralModelLabel = 'justificatifs';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.user.name')->label('Étudiant')->searchable()->sortable(),
                TextColumn::make('date_from')->label('Du')->date(),
                TextColumn::make('date_to')->label('Au')->date(),
                TextColumn::make('reason')->label('Motif')->limit(40),
                TextColumn::make('status')->label('Statut')->badge()
                    ->color(fn (JustificationStatus $state) => match ($state) {
                        JustificationStatus::Approved => 'success',
                        JustificationStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Déposé le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options([
                    'pending' => 'En attente',
                    'approved' => 'Approuvé',
                    'rejected' => 'Refusé',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approuver')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Justification $record) => $record->status === JustificationStatus::Pending)
                    ->schema([
                        Textarea::make('admin_comment')->label('Commentaire')->maxLength(1000),
                    ])
                    ->action(fn (Justification $record, array $data) => app(JustificationService::class)->review(
                        $record,
                        JustificationStatus::Approved,
                        $data['admin_comment'] ?? null,
                        auth()->user(),
                    )),
                Action::make('reject')
                    ->label('Refuser')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Justification $record) => $record->status === JustificationStatus::Pending)
                    ->schema([
                        Textarea::make('admin_comment')->label('Motif du refus')->required()->maxLength(1000),
                    ])
                    ->action(fn (Justification $record, array $data) => app(JustificationService::class)->review(
                        $record,
                        JustificationStatus::Rejected,
                        $data['admin_comment'],
                        auth()->user(),
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJustifications::route('/'),
        ];
    }
}
