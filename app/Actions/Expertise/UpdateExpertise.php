<?php

declare(strict_types=1);

namespace App\Actions\Expertise;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Models\Expertise;
use App\Models\User;
use App\Support\ContentCache;
use App\Support\LucideIcon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

final class UpdateExpertise
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Expertise $expertise, User $actor, array $data): Expertise
    {
        Gate::forUser($actor)->authorize('update', $expertise);

        if (array_key_exists('icon', $data)) {
            $icon = trim((string) $data['icon']);

            if ($icon !== '' && ! LucideIcon::exists($icon)) {
                throw new DomainRuleViolation('L’icône sélectionnée n’est pas disponible sur le site.');
            }

            $data['icon'] = $icon !== '' ? $icon : null;
        }

        $expertise->fill(Arr::only($data, ['icon']));
        $expertise->save();

        if (array_key_exists('sort_order', $data)) {
            $this->reposition($expertise, (int) $data['sort_order']);
        }

        if (array_key_exists('product_ids', $data) && is_array($data['product_ids'])) {
            $expertise->products()->sync($data['product_ids']);
        }

        ContentCache::flush();

        return $expertise->refresh();
    }

    private function reposition(Expertise $expertise, int $requestedPosition): void
    {
        $orderedIds = Expertise::query()
            ->whereKeyNot($expertise->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $position = max(1, min($requestedPosition, count($orderedIds) + 1));

        array_splice($orderedIds, $position - 1, 0, [(int) $expertise->getKey()]);

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Expertise::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }
}
