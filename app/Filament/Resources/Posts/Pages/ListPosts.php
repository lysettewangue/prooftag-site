<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Pages\EditorialOverview;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    public function getSubheading(): ?string
    {
        return 'Seuls les contenus portant le statut « Publié » apparaissent automatiquement sur l’accueil et la page Actualités & Articles.';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $trashedCount = Post::onlyTrashed()->count();

        return [
            'active' => Tab::make('Actualités et articles actifs')
                ->icon(Heroicon::OutlinedNewspaper)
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
            Action::make('editorialOverview')
                ->label('Vue d’ensemble')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(EditorialOverview::getUrl()),
            CreateAction::make()
                ->label('Ajouter une actualité ou un article'),
        ];
    }
}
