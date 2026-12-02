<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Pages\SolutionsOverview;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $trashedCount = Product::onlyTrashed()->count();

        return [
            'active' => Tab::make('Produits actifs')
                ->icon(Heroicon::OutlinedCube)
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
            Action::make('solutionsOverview')
                ->label('Vue d’ensemble')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->url(SolutionsOverview::getUrl()),
            Action::make('viewProductsPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/produits'), shouldOpenInNewTab: true),
            CreateAction::make()
                ->label('Ajouter un produit'),
        ];
    }
}
