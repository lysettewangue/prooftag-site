<?php

declare(strict_types=1);

namespace App\Actions\Inspection;

use App\Enums\EquipmentLifecycle;
use App\Models\Equipment;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateEquipment
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Equipment $equipment, User $actor, array $data): Equipment
    {
        Gate::forUser($actor)->authorize('update', $equipment);

        if (isset($data['lifecycle'])) {
            $equipment->lifecycle = EquipmentLifecycle::from((string) $data['lifecycle']);
        }

        $equipment->save();

        if (array_key_exists('sort_order', $data)) {
            $this->reposition($equipment, (int) $data['sort_order']);
        }

        ContentCache::flush();

        return $equipment->refresh();
    }

    private function reposition(Equipment $equipment, int $requestedPosition): void
    {
        $orderedIds = Equipment::query()
            ->whereKeyNot($equipment->getKey())
            ->orderBy('sort_order')->orderBy('id')
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $position = max(1, min($requestedPosition, count($orderedIds) + 1));
        array_splice($orderedIds, $position - 1, 0, [(int) $equipment->getKey()]);

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Equipment::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }
}
