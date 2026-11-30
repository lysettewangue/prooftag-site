<?php

declare(strict_types=1);

namespace App\Filament\Resources\StaffUsers\Pages;

use App\Filament\Pages\AdministrationOverview;
use App\Filament\Resources\StaffUsers\StaffUserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListStaffUsers extends ListRecords
{
    protected static string $resource = StaffUserResource::class;

    public function getSubheading(): string
    {
        return 'Créez les comptes autorisés à administrer le site et attribuez un seul rôle à chaque personne.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('understandRoles')
                ->label('Comprendre les rôles')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->url(AdministrationOverview::getUrl().'#administration-roles'),
            CreateAction::make()
                ->label('Ajouter un utilisateur')
                ->icon(Heroicon::OutlinedUserPlus),
        ];
    }
}
