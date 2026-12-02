<?php

declare(strict_types=1);

namespace App\Filament\Resources\InspectionCentres\Pages;

use App\Filament\Pages\CentresOverview;
use App\Filament\Resources\InspectionCentres\InspectionCentreResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListInspectionCentres extends ListRecords
{
    protected static string $resource = InspectionCentreResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('centresOverview')
                ->label('Vue d’ensemble')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->url(CentresOverview::getUrl()),
            Action::make('viewDirectory')
                ->label('Voir l’annuaire public')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/centres-de-controle'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Ajouter un centre'),
        ];
    }
}
