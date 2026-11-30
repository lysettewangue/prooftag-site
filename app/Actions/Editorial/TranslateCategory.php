<?php

declare(strict_types=1);

namespace App\Actions\Editorial;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\User;
use App\Support\ContentCache;
use App\Support\UniqueTranslationSlug;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

final class TranslateCategory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Category $category, User $actor, array $data): CategoryTranslation
    {
        $locale = Locale::from((string) $data['locale']);

        Gate::forUser($actor)->authorize(
            $locale === Locale::French ? 'update' : 'translate',
            $category,
        );

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw new DomainRuleViolation('Le nom de la catégorie est obligatoire.');
        }

        $slug = UniqueTranslationSlug::make(
            CategoryTranslation::class,
            'category_id',
            (int) $category->id,
            $locale->value,
            trim((string) ($data['slug'] ?? '')) ?: $name,
        );

        if ($slug === '') {
            throw new DomainRuleViolation('L’adresse de la catégorie ne peut pas être générée à partir de ce nom.');
        }

        $translation = $category->translations()->updateOrCreate(
            ['locale' => $locale->value],
            array_merge(
                Arr::only($data, ['meta_title', 'meta_description', 'canonical_path']),
                [
                    'slug' => $slug,
                    'name' => $name,
                ],
            ),
        );

        if (! $translation instanceof CategoryTranslation) {
            throw new DomainRuleViolation('La catégorie n’a pas pu être enregistrée.');
        }

        ContentCache::flush();

        return $translation;
    }
}
