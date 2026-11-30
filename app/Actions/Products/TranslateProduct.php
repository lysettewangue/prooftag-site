<?php

declare(strict_types=1);

namespace App\Actions\Products;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

final class TranslateProduct
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Product $product, User $actor, array $data): ProductTranslation
    {
        $locale = Locale::from((string) $data['locale']);
        Gate::forUser($actor)->authorize(
            $locale === Locale::French ? 'update' : 'translate',
            $product,
        );
        $slug = $product->slug_fragment;

        if (isset($data['slug']) && $data['slug'] !== $slug) {
            throw new DomainRuleViolation('L’adresse de cette solution est protégée afin de préserver les liens du site.');
        }

        $translation = $product->translations()->updateOrCreate(
            ['locale' => $locale->value],
            array_merge(
                Arr::only($data, ['summary', 'body', 'external_label', 'meta_title', 'meta_description', 'canonical_path']),
                ['slug' => $slug],
            ),
        );

        if (! $translation instanceof ProductTranslation) {
            throw new DomainRuleViolation('Les informations de la solution n’ont pas pu être enregistrées.');
        }

        ContentCache::flush();

        return $translation;
    }
}
