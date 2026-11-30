<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLog;

use App\Filament\Resources\ActivityLog\Pages\ListActivityLog;
use App\Filament\Resources\ActivityLog\Pages\ViewActivityLog;
use App\Models\Activity;
use App\Support\ActivityPresenter;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ActivityLogResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Journal';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'audit';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canForceDelete(Model $record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Résumé de l’événement')
                ->description('Ce journal est en lecture seule et ne conserve jamais les mots de passe.')
                ->schema([
                    TextEntry::make('created_at')->dateTime('d/m/Y à H:i:s')->label('Date et heure'),
                    TextEntry::make('event')
                        ->label('Action')
                        ->badge()
                        ->color(fn (Activity $record): string => ActivityPresenter::eventColor($record->event))
                        ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state)),
                    TextEntry::make('actor')
                        ->label('Auteur')
                        ->state(fn (Activity $record): string => ActivityPresenter::actor($record)),
                    TextEntry::make('subject')
                        ->label('Élément concerné')
                        ->state(fn (Activity $record): string => ActivityPresenter::subject($record)),
                    TextEntry::make('summary')
                        ->label('Description')
                        ->state(fn (Activity $record): string => ActivityPresenter::summary($record))
                        ->columnSpanFull(),
                    TextEntry::make('details')
                        ->label('Informations utiles')
                        ->state(fn (Activity $record): string => ActivityPresenter::details($record))
                        ->columnSpanFull(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->dateTime('d/m/Y à H:i')
                    ->label('Date')
                    ->sortable(),
                TextColumn::make('event')
                    ->label('Action')
                    ->badge()
                    ->color(fn (Activity $record): string => ActivityPresenter::eventColor($record->event))
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state)),
                TextColumn::make('summary')
                    ->label('Description')
                    ->state(fn (Activity $record): string => ActivityPresenter::summary($record))
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where('description', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")),
                TextColumn::make('actor')
                    ->label('Auteur')
                    ->state(fn (Activity $record): string => ActivityPresenter::actor($record))
                    ->wrap(),
                TextColumn::make('subject')
                    ->label('Élément concerné')
                    ->state(fn (Activity $record): string => ActivityPresenter::subject($record))
                    ->wrap(),
                TextColumn::make('log_name')
                    ->label('Type')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::logLabel($state)),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('Type d’activité')
                    ->options([
                        'auth' => 'Connexions',
                        'staff' => 'Administration',
                    ]),
                SelectFilter::make('event')
                    ->label('Action')
                    ->options(ActivityPresenter::eventOptions()),
                Filter::make('period')
                    ->label('Période')
                    ->schema([
                        DatePicker::make('from')->label('Du'),
                        DatePicker::make('until')->label('Au'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ])
            ->recordUrl(fn (Model $record): string => self::getUrl('view', ['record' => $record]))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('causer')
                ->latest('id'))
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50])
            ->emptyStateHeading('Aucune activité enregistrée')
            ->emptyStateDescription('Les connexions et les modifications sensibles apparaîtront ici automatiquement.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLog::route('/'),
            'view' => ViewActivityLog::route('/{record}'),
        ];
    }

    public static function getModelLabel(): string
    {
        return 'événement';
    }

    public static function getPluralModelLabel(): string
    {
        return 'événements';
    }
}
