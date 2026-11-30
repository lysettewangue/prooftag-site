<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamMembers\Pages;

use App\Filament\Pages\AboutOverview;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Support\TeamBannerAction;
use App\Models\TeamMember;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListTeamMembers extends ListRecords
{
    protected static string $resource = TeamMemberResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $trashedCount = TeamMember::onlyTrashed()->count();

        return [
            'active' => Tab::make('Équipe active')
                ->icon(Heroicon::OutlinedUserGroup)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()),
            'trash' => Tab::make('Corbeille')
                ->icon(Heroicon::OutlinedTrash)
                ->badge($trashedCount)
                ->badgeColor($trashedCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('aboutOverview')
                ->label('Vue d’ensemble À propos')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(AboutOverview::getUrl()),
            TeamBannerAction::make(),
            CreateAction::make(),
        ];
    }
}
