<?php

declare(strict_types=1);

namespace App\Actions\Products;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\ProductCode;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateProduct
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Product $product, User $actor, array $data): Product
    {
        Gate::forUser($actor)->authorize('update', $product);

        $externalUrl = array_key_exists('external_url', $data)
            ? trim((string) ($data['external_url'] ?? ''))
            : $product->external_url;

        if (
            $product->coreCode() === ProductCode::CtVerif
            && $product->publication_status === PublicationStatus::Published
            && $externalUrl === ''
        ) {
            throw new DomainRuleViolation('Archivez CT-VERIF avant de supprimer l’adresse de sa plateforme.');
        }

        if (array_key_exists('external_url', $data)) {
            $data['external_url'] = $externalUrl !== '' ? $externalUrl : null;
        }

        $allowed = ['external_url'];

        if (! $product->isCoreProduct()) {
            $allowed[] = 'public_name';
        }

        $product->fill(Arr::only($data, $allowed));
        $product->save();

        if (array_key_exists('sort_order', $data)) {
            $this->reposition($product, (int) $data['sort_order']);
        }

        if (array_key_exists('expertise_ids', $data) && is_array($data['expertise_ids'])) {
            $product->expertises()->sync($data['expertise_ids']);
        }

        ContentCache::flush();

        return $product->refresh();
    }

    private function reposition(Product $product, int $requestedPosition): void
    {
        $orderedIds = Product::query()
            ->whereKeyNot($product->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
        $position = max(1, min($requestedPosition, count($orderedIds) + 1));

        array_splice($orderedIds, $position - 1, 0, [(int) $product->getKey()]);

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Product::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }
}
