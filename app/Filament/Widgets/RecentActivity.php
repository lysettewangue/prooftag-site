<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Models\Activity;
use App\Models\User;
use App\Support\ActivityPresenter;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;

final class RecentActivity extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && Gate::forUser($user)->allows('viewAny', Activity::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Activité récente')
            ->description('Dernières modifications sensibles, hors simples connexions.')
            ->query(Activity::query()
                ->where('log_name', 'staff')
                ->with('causer')
                ->latest('id')
                ->limit(6))
            ->columns([
                TextColumn::make('event')
                    ->label('Action')
                    ->badge()
                    ->color(fn (Activity $record): string => ActivityPresenter::eventColor($record->event))
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state)),
                TextColumn::make('summary')
                    ->label('Description')
                    ->state(fn (Activity $record): string => ActivityPresenter::summary($record))
                    ->wrap(),
                TextColumn::make('actor')
                    ->label('Auteur')
                    ->state(fn (Activity $record): string => ActivityPresenter::actor($record))
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y à H:i'),
            ])
            ->recordUrl(fn (Activity $record): string => ActivityLogResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Aucune modification récente')
            ->emptyStateDescription('Les prochaines actions sensibles apparaîtront ici.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }
}
