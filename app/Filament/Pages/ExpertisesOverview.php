<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Expertises\ExpertiseResource;
use App\Models\Expertise;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class ExpertisesOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup = 'Expertises';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des expertises';

    protected static ?string $slug = 'expertises-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.expertises-overview';

    public static function canAccess(): bool
    {
        return ExpertiseResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Gérez les domaines d’expertise, leurs pages détaillées et les solutions qui leur sont associées.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newExpertise')
                ->label('Ajouter une expertise')
                ->icon(Heroicon::OutlinedPlus)
                ->url(ExpertiseResource::getUrl('create')),
            Action::make('viewExpertisesPage')
                ->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/expertises'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $total = Expertise::query()->count();
        $published = Expertise::query()->publiclyVisible(now())->forLocale('fr')->count();
        $withCustomImage = Expertise::query()->whereHas('media', fn ($query) => $query->where('collection_name', 'images'))->count();
        $solutionLinks = Expertise::query()->withCount('products')->get()->sum('products_count');

        return [
            'cards' => [
                [
                    'label' => 'Domaines d’expertise',
                    'description' => 'Chaque expertise publiée alimente automatiquement une carte du catalogue et sa page détaillée.',
                    'value' => $published,
                    'value_label' => "publiée(s) sur {$total}",
                    'manage_url' => ExpertiseResource::getUrl('index'),
                    'create_url' => ExpertiseResource::getUrl('create'),
                    'site_url' => url('/expertises'),
                ],
                [
                    'label' => 'Illustrations et solutions',
                    'description' => 'Les images personnalisées et les solutions associées sont gérées directement dans chaque fiche d’expertise.',
                    'value' => $withCustomImage,
                    'value_label' => "image(s) personnalisée(s) · {$solutionLinks} association(s)",
                    'manage_url' => ExpertiseResource::getUrl('index'),
                    'create_url' => null,
                    'site_url' => url('/expertises'),
                ],
            ],
        ];
    }
}
