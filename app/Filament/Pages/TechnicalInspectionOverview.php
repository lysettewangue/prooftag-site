<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PageCode;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Resources\SecurityPoints\SecurityPointResource;
use App\Filament\Resources\TechnicalInspection\TechnicalInspectionResource;
use App\Models\Equipment;
use App\Models\Page as PageModel;
use App\Models\SecurityPoint;
use App\Support\CmsPublicUrl;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class TechnicalInspectionOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static string|\UnitEnum|null $navigationGroup = 'Contrôle technique';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion du contrôle technique';

    protected static ?string $slug = 'technical-inspection-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.technical-inspection-overview';

    public static function canAccess(): bool
    {
        return TechnicalInspectionResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Pilotez la présentation générale, les 12 points de sécurisation et les équipements affichés sur le site.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewTechnicalInspection')
                ->label('Voir sur le site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/controle-technique'), shouldOpenInNewTab: true),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $hub = PageModel::query()
            ->where('code', PageCode::TechnicalInspection)
            ->with('translations')
            ->first();

        return [
            'pageCards' => [[
                'label' => 'Présentation générale',
                'description' => 'Titre, introduction et référencement de la page Contrôle technique.',
                'status' => $hub?->publication_status->value ?? 'missing',
                'status_label' => $hub?->publication_status->label() ?? 'Indisponible',
                'manage_url' => $hub instanceof PageModel
                    ? TechnicalInspectionResource::getUrl('edit', ['record' => $hub])
                    : TechnicalInspectionResource::getUrl('index'),
                'site_url' => $hub instanceof PageModel ? CmsPublicUrl::forRecord($hub) : null,
            ]],
            'catalogCards' => [
                [
                    'label' => '12 points',
                    'description' => 'Titres et explications des douze points du processus sécurisé.',
                    'total' => SecurityPoint::query()->count(),
                    'published' => SecurityPoint::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    'manage_url' => SecurityPointResource::getUrl('index'),
                    'site_url' => url('/controle-technique/points-de-securisation'),
                ],
                [
                    'label' => 'Équipements',
                    'description' => 'Matériels, images et fiches détaillées présentés au public.',
                    'total' => Equipment::query()->count(),
                    'published' => Equipment::query()->publiclyVisible(now())->forLocale('fr')->count(),
                    'manage_url' => EquipmentResource::getUrl('index'),
                    'site_url' => url('/controle-technique/equipements'),
                ],
            ],
        ];
    }
}
