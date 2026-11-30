<?php

declare(strict_types=1);

namespace App\Filament\Resources\LibraryDocuments\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Pages\ResourcesOverview;
use App\Filament\Resources\LibraryDocuments\LibraryDocumentResource;
use App\Models\Resource as CmsResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListLibraryDocuments extends ListRecords
{
    protected static string $resource = LibraryDocumentResource::class;

    public function getSubheading(): string
    {
        return 'Créez, classez et publiez les PDF affichés automatiquement dans la bibliothèque publique du site.';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $trashedCount = CmsResource::onlyTrashed()->count();

        return [
            'active' => Tab::make('Tous les documents')
                ->icon(Heroicon::OutlinedDocumentText)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()),
            'published' => Tab::make('Publiés')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->withoutTrashed()
                    ->where('publication_status', PublicationStatus::Published)),
            'preparation' => Tab::make('En préparation')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->withoutTrashed()
                    ->whereNotIn('publication_status', [PublicationStatus::Published, PublicationStatus::Archived])),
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
            Action::make('resourcesOverview')
                ->label('Vue d’ensemble Ressources')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(ResourcesOverview::getUrl()),
            Action::make('viewResourcesPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/ressources'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Ajouter un document'),
        ];
    }
}
