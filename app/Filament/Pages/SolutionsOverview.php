<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class SolutionsOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Solutions';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des solutions';

    protected static ?string $slug = 'solutions-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.solutions-overview';

    public static function canAccess(): bool
    {
        return ProductResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Gérez le catalogue, l’ordre, les images et les pages détaillées des solutions.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newSolution')
                ->label('Ajouter une solution')
                ->icon(Heroicon::OutlinedPlus)
                ->url(ProductResource::getUrl('create')),
            Action::make('viewSolutionsPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/produits'), shouldOpenInNewTab: true),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $total = Product::query()->count();
        $published = Product::query()->publiclyVisible(now())->forLocale('fr')->count();
        $withCustomImage = Product::query()
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'images'))
            ->count();

        return [
            'cards' => [
                [
                    'label' => 'Catalogue des solutions',
                    'description' => 'Chaque solution publiée alimente le catalogue, sa fiche détaillée et les emplacements prévus sur l’accueil.',
                    'value' => $published,
                    'value_label' => "publiée(s) sur {$total}",
                    'manage_url' => ProductResource::getUrl('index'),
                    'create_url' => ProductResource::getUrl('create'),
                    'site_url' => url('/produits'),
                ],
                [
                    'label' => 'Ordre et illustrations',
                    'description' => 'La position et l’image principale de chaque carte se règlent dans sa fiche, sans modifier le design du site.',
                    'value' => $withCustomImage,
                    'value_label' => "image(s) personnalisée(s) sur {$total}",
                    'manage_url' => ProductResource::getUrl('index'),
                    'create_url' => null,
                    'site_url' => url('/produits'),
                ],
            ],
        ];
    }
}
