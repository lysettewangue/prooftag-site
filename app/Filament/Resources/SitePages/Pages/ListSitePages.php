<?php

declare(strict_types=1);

namespace App\Filament\Resources\SitePages\Pages;

use App\Filament\Resources\SitePages\SitePageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListSitePages extends ListRecords
{
    protected static string $resource = SitePageResource::class;

    public function getSubheading(): string
    {
        return 'Chaque ligne indique exactement les textes modifiables et donne accès au module qui alimente la page. Les fiches publiées restent visibles sur le site.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewSite')
                ->label('Voir le site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
        ];
    }
}
