<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLog\Pages;

use App\Filament\Pages\AdministrationOverview;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListActivityLog extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    public function getSubheading(): string
    {
        return 'Consultez les connexions et les actions sensibles. Ce journal est automatique et ne peut pas être modifié.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('administrationOverview')
                ->label('Vue d’ensemble des accès')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->url(AdministrationOverview::getUrl()),
        ];
    }
}
