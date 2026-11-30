<?php

declare(strict_types=1);

namespace App\Actions\Editorial;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\Locale;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\User;
use App\Support\BodyContent;
use App\Support\ContentCache;
use App\Support\UniqueTranslationSlug;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

final class TranslatePost
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Post $post, User $actor, array $data): PostTranslation
    {
        $locale = Locale::from((string) $data['locale']);

        Gate::forUser($actor)->authorize(
            $locale === Locale::French ? 'update' : 'translate',
            $post,
        );

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw new DomainRuleViolation('Le titre de la publication est obligatoire.');
        }

        $slug = UniqueTranslationSlug::make(
            PostTranslation::class,
            'post_id',
            (int) $post->id,
            $locale->value,
            trim((string) ($data['slug'] ?? '')) ?: $title,
        );

        if ($slug === '') {
            throw new DomainRuleViolation('L’adresse de la publication ne peut pas être générée à partir de ce titre.');
        }

        $summary = $data['summary'] ?? null;
        $summary = is_string($summary) ? trim($summary) : null;

        $translation = $post->translations()->updateOrCreate(
            ['locale' => $locale->value],
            array_merge(
                Arr::only($data, ['meta_title', 'meta_description', 'canonical_path']),
                [
                    'slug' => $slug,
                    'title' => $title,
                    'summary' => $summary === '' ? null : $summary,
                    'body' => BodyContent::fromForm($data['body'] ?? null),
                ],
            ),
        );

        if (! $translation instanceof PostTranslation) {
            throw new DomainRuleViolation('La publication n’a pas pu être enregistrée.');
        }

        ContentCache::flush();

        return $translation;
    }
}
