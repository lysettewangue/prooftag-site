<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Pages\EditorialOverview;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $trashedCount = Category::onlyTrashed()->count();

        return [
            'active' => Tab::make('Catégories de classement actives')
                ->icon(Heroicon::OutlinedTag)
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
            Action::make('newPost')
                ->label('Créer une actualité ou un article')
                ->icon(Heroicon::OutlinedNewspaper)
                ->url(PostResource::getUrl('create')),
            Action::make('editorialOverview')
                ->label('Vue d’ensemble')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(EditorialOverview::getUrl()),
            CreateAction::make()
                ->label('Ajouter une catégorie de classement')
                ->color('gray'),
        ];
    }
}
