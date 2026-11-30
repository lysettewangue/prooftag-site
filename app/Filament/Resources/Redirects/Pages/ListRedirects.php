<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    public function getSubheading(): string
    {
        return 'Évitez les erreurs 404 en envoyant les anciennes adresses vers leurs nouvelles pages. Désactivez une règle lorsqu’elle ne doit plus être appliquée.';
    }

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nouvelle redirection')->icon('heroicon-o-plus'),
        ];
    }
}
