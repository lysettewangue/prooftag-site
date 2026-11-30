<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaLibrary\Pages;

use App\Filament\Pages\ResourcesOverview;
use App\Filament\Resources\MediaLibrary\MediaLibraryResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListMediaLibrary extends ListRecords
{
    protected static string $resource = MediaLibraryResource::class;

    public function getSubheading(): string
    {
        return 'Inventaire des images et PDF déjà utilisés par les contenus du site. L’ajout d’un fichier se fait depuis la fiche concernée.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('resourcesOverview')
                ->label('Vue d’ensemble Ressources')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('gray')
                ->url(ResourcesOverview::getUrl()),
        ];
    }
}
