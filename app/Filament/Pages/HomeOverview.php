<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PageCode;
use App\Filament\Resources\Expertises\ExpertiseResource;
use App\Filament\Resources\InspectionCentres\InspectionCentreResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\SecurityPoints\SecurityPointResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Expertise;
use App\Models\InspectionCentre;
use App\Models\Page as PageModel;
use App\Models\Post;
use App\Models\Product;
use App\Models\SecurityPoint;
use Filament\Actions\Action;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class HomeOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|\UnitEnum|null $navigationGroup = 'Accueil';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion de la page d’accueil';

    protected static ?string $slug = 'home-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.home-overview';

    public static function canAccess(): bool
    {
        return SitePageResource::canViewAny();
    }

    /** @return array<int, NavigationItem> */
    public static function getNavigationItems(): array
    {
        $home = PageModel::query()->where('code', PageCode::Home)->first();
        $editorUrl = $home instanceof PageModel
            ? SitePageResource::getUrl('edit', ['record' => $home])
            : SitePageResource::getUrl('index');

        return [
            NavigationItem::make('Vue d’ensemble')
                ->key(static::class.'.overview')
                ->group('Accueil')
                ->icon(Heroicon::OutlinedHome)
                ->sort(1)
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteName()))
                ->url(static::getUrl()),
            NavigationItem::make('Textes de la page')
                ->key(static::class.'.content')
                ->group('Accueil')
                ->icon(Heroicon::OutlinedDocumentText)
                ->sort(2)
                ->url($editorUrl),
        ];
    }

    public function getSubheading(): string
    {
        return 'Gérez les textes principaux et les contenus qui alimentent automatiquement l’accueil.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        $home = $this->homePage();

        return [
            Action::make('editHome')
                ->label('Modifier les textes de l’accueil')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url($home ? SitePageResource::getUrl('edit', ['record' => $home]) : SitePageResource::getUrl('index')),
            Action::make('viewHome')
                ->label('Voir l’accueil')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'editorialUrl' => ($home = $this->homePage())
                ? SitePageResource::getUrl('edit', ['record' => $home])
                : SitePageResource::getUrl('index'),
            'cards' => [
                $this->catalogCard(
                    'Produits & solutions',
                    Product::query()->count(),
                    Product::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    ProductResource::getUrl('index'),
                    '/produits',
                    'Les cinq premières solutions publiées alimentent les cartes de l’accueil.',
                ),
                $this->catalogCard(
                    'Expertises',
                    Expertise::query()->count(),
                    Expertise::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    ExpertiseResource::getUrl('index'),
                    '/expertises',
                    'Les expertises publiées alimentent automatiquement cette section.',
                ),
                $this->catalogCard(
                    'Étapes du contrôle',
                    SecurityPoint::query()->count(),
                    SecurityPoint::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    SecurityPointResource::getUrl('index'),
                    '/controle-technique#points-de-controle',
                    'Les points publiés composent le parcours présenté sur l’accueil.',
                ),
                $this->catalogCard(
                    'Centres de contrôle',
                    InspectionCentre::query()->count(),
                    InspectionCentre::query()->publiclyListed()->forLocale('fr')->count(),
                    InspectionCentreResource::getUrl('index'),
                    '/centres-de-controle',
                    'La carte et la sélection de centres utilisent l’annuaire publié.',
                ),
                $this->catalogCard(
                    'Actualités & articles',
                    Post::query()->count(),
                    Post::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    PostResource::getUrl('index'),
                    '/actualites',
                    'Les trois publications les plus récentes apparaissent automatiquement.',
                ),
            ],
        ];
    }

    private function homePage(): ?PageModel
    {
        return PageModel::query()->where('code', PageCode::Home)->first();
    }

    private function catalogCard(
        string $label,
        int $total,
        int $published,
        string $manageUrl,
        string $sitePath,
        string $description,
    ): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'total' => $total,
            'published' => $published,
            'manage_url' => $manageUrl,
            'site_url' => url($sitePath),
        ];
    }
}
