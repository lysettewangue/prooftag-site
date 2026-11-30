<?php

declare(strict_types=1);

namespace App\Filament\Resources\Expertises\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Pages\ExpertisesOverview;
use App\Filament\Resources\Expertises\ExpertiseResource;
use App\Models\Expertise;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListExpertises extends ListRecords
{
    protected static string $resource = ExpertiseResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $trashedCount = Expertise::onlyTrashed()->count();

        return [
            'active' => Tab::make('Toutes les expertises')->icon(Heroicon::OutlinedAcademicCap)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()),
            'published' => Tab::make('Publiées')->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->withoutTrashed()
                    ->where('publication_status', PublicationStatus::Published)),
            'preparation' => Tab::make('En préparation')->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->withoutTrashed()
                    ->whereNotIn('publication_status', [PublicationStatus::Published, PublicationStatus::Archived])),
            'trash' => Tab::make('Corbeille')->icon(Heroicon::OutlinedTrash)
                ->badge($trashedCount)->badgeColor($trashedCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('expertisesOverview')->label('Vue d’ensemble Expertises')
                ->icon(Heroicon::OutlinedSquares2x2)->color('gray')
                ->url(ExpertisesOverview::getUrl()),
            Action::make('viewExpertisesPage')->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/expertises'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Ajouter une expertise'),
        ];
    }
}
