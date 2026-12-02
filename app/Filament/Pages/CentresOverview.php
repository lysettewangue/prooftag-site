<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\CentreVerificationStatus;
use App\Filament\Resources\InspectionCentres\InspectionCentreResource;
use App\Models\InspectionCentre;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class CentresOverview extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Centres';

    protected static ?string $navigationLabel = 'Vue d’ensemble';

    protected static ?string $title = 'Gestion des centres de contrôle';

    protected static ?string $slug = 'centres-overview';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.centres-overview';

    public static function canAccess(): bool
    {
        return InspectionCentreResource::canViewAny();
    }

    public function getSubheading(): string
    {
        return 'Gérez l’annuaire, la vérification et l’ordre des centres affichés sur la carte publique.';
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('newCentre')
                ->label('Ajouter un centre')
                ->icon(Heroicon::OutlinedPlus)
                ->url(InspectionCentreResource::getUrl('create')),
            Action::make('viewCentresPage')
                ->label('Voir l’annuaire public')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/centres-de-controle'), shouldOpenInNewTab: true),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $total = InspectionCentre::query()->count();
        $published = InspectionCentre::query()
            ->where('verification_status', CentreVerificationStatus::Active)
            ->forLocale('fr')
            ->count();
        $unverified = InspectionCentre::query()
            ->where('verification_status', CentreVerificationStatus::Unverified)
            ->count();
        $unavailable = InspectionCentre::query()
            ->where('verification_status', CentreVerificationStatus::TemporarilyUnavailable)
            ->count();
        $archived = InspectionCentre::query()
            ->where('verification_status', CentreVerificationStatus::Archived)
            ->count();

        return [
            'cards' => [
                [
                    'label' => 'Annuaire public',
                    'description' => 'Seuls les centres vérifiés, actifs et renseignés en français apparaissent sur la carte publique.',
                    'value' => $published,
                    'value_label' => "publié(s) sur {$total}",
                    'manage_url' => InspectionCentreResource::getUrl('index'),
                    'create_url' => InspectionCentreResource::getUrl('create'),
                    'site_url' => url('/centres-de-controle'),
                ],
                [
                    'label' => 'Suivi des vérifications',
                    'description' => 'Les centres hors ligne restent conservés dans l’administration jusqu’à leur vérification ou leur réactivation.',
                    'value' => $unverified,
                    'value_label' => "à vérifier · {$unavailable} indisponible(s) · {$archived} archivé(s)",
                    'manage_url' => InspectionCentreResource::getUrl('index'),
                    'create_url' => null,
                    'site_url' => url('/centres-de-controle'),
                ],
            ],
        ];
    }
}
