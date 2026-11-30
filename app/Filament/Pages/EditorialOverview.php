<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PostKind;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Models\Category;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class EditorialOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|\UnitEnum|null $navigationGroup = 'Actualités & Articles';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des actualités et articles';

    protected static ?string $slug = 'editorial-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.editorial-overview';

    public static function canAccess(): bool
    {
        return PostResource::canViewAny() || CategoryResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Créez, classez et publiez les contenus affichés sur la page publique Actualités & Articles.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newPost')
                ->label('Nouvelle actualité ou article')
                ->icon(Heroicon::OutlinedPlus)
                ->url(PostResource::getUrl('create')),
            Action::make('viewNewsPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/actualites'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $totalPosts = Post::query()->count();
        $publishedPosts = Post::query()->publiclyVisible(now())->forLocale('fr')->count();
        $newsCount = Post::query()->where('kind', PostKind::News)->count();
        $articleCount = Post::query()->where('kind', PostKind::Article)->count();
        $totalCategories = Category::query()->count();
        $publishedCategories = Category::query()->publiclyVisible(now())->forLocale('fr')->count();

        return [
            'cards' => [
                [
                    'label' => 'Actualités et articles',
                    'description' => "{$newsCount} actualité(s) et {$articleCount} article(s) enregistrés. Les brouillons restent invisibles jusqu’à leur publication.",
                    'total' => $totalPosts,
                    'published' => $publishedPosts,
                    'manage_url' => PostResource::getUrl('index'),
                    'create_url' => PostResource::getUrl('create'),
                    'create_label' => 'Créer une actualité ou un article',
                    'site_url' => url('/actualites'),
                ],
                [
                    'label' => 'Catégories de classement',
                    'description' => 'Ces fiches servent seulement à classer les contenus. Elles ne créent jamais une actualité ou un article sur le site.',
                    'total' => $totalCategories,
                    'published' => $publishedCategories,
                    'manage_url' => CategoryResource::getUrl('index'),
                    'create_url' => CategoryResource::getUrl('create'),
                    'create_label' => 'Créer une catégorie',
                    'site_url' => url('/actualites'),
                ],
            ],
        ];
    }
}
