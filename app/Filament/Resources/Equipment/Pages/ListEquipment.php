<?php

declare(strict_types=1);

namespace App\Filament\Resources\Equipment\Pages;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Models\Equipment;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

final class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $trashedCount = Equipment::onlyTrashed()->count();

        return [
            'active' => Tab::make('Équipements actifs')->icon(Heroicon::OutlinedCpuChip)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()),
            'trash' => Tab::make('Corbeille')->icon(Heroicon::OutlinedTrash)
                ->badge($trashedCount)->badgeColor($trashedCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewEquipmentPage')->label('Voir la page publique')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/controle-technique/equipements'), shouldOpenInNewTab: true),
            CreateAction::make()->label('Ajouter un équipement'),
        ];
    }
}
