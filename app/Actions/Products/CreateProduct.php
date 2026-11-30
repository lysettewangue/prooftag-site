<?php

declare(strict_types=1);

namespace App\Actions\Products;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class CreateProduct
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Product
    {
        Gate::forUser($actor)->authorize('create', Product::class);

        $name = trim((string) ($data['public_name'] ?? ''));

        if ($name === '') {
            throw new DomainRuleViolation('Le nom du produit est obligatoire.');
        }

        $slug = $this->uniqueSlug($name);
        $sortOrder = ((int) Product::withTrashed()->max('sort_order')) + 1;

        if ($sortOrder > 255) {
            throw new DomainRuleViolation('Le nombre maximal de produits a été atteint.');
        }

        $product = Product::query()->create([
            'code' => $this->uniqueCode($name),
            'public_name' => $name,
            'sort_order' => $sortOrder,
            'slug_fragment' => $slug,
            'external_url' => filled($data['external_url'] ?? null)
                ? trim((string) $data['external_url'])
                : null,
            'publication_status' => PublicationStatus::Draft,
        ]);

        ContentCache::flush();

        return $product;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'produit';
        }

        $candidate = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug_fragment', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function uniqueCode(string $name): string
    {
        $fragment = (string) Str::of(Str::ascii($name))
            ->upper()
            ->replaceMatches('/[^A-Z0-9]+/', '_')
            ->trim('_')
            ->limit(190, '');
        $base = 'CUSTOM_'.($fragment !== '' ? $fragment : 'PRODUCT');
        $candidate = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('code', $candidate)->exists()) {
            $candidate = $base.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
