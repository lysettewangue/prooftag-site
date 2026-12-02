<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Page;

final class ContactEditorialContent
{
    /** @var list<string> */
    private const SLOTS = ['contact_hero', 'contact_details'];

    /** @return array{hero_body: string, details_body: string} */
    public static function forPage(?Page $page, string $locale): array
    {
        $translation = $page?->translationFor($locale);

        return array_replace(
            self::defaults($locale),
            self::fromBlocks(is_object($translation) ? $translation->blocks : null),
        );
    }

    /** @return array{hero_body: string, details_body: string} */
    public static function defaults(string $locale): array
    {
        /** @var array<string, mixed> $copy */
        $copy = (array) __('ui.contact', locale: $locale);

        return [
            'hero_body' => (string) ($copy['hero_lede'] ?? ''),
            'details_body' => (string) ($copy['details_body'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public static function toBlocks(array $state, mixed $existingBlocks): array
    {
        $preserved = collect(is_array($existingBlocks) ? $existingBlocks : [])
            ->filter(function (mixed $block): bool {
                if (! is_array($block)) {
                    return false;
                }

                if (in_array($block['slot'] ?? null, self::SLOTS, true)) {
                    return false;
                }

                return isset($block['slot']) || ($block['type'] ?? null) !== 'rich_text';
            })
            ->values()
            ->all();

        return [
            ...$preserved,
            [
                'type' => 'rich_text',
                'slot' => 'contact_hero',
                'content' => trim((string) ($state['hero_body'] ?? '')),
            ],
            [
                'type' => 'rich_text',
                'slot' => 'contact_details',
                'content' => trim((string) ($state['details_body'] ?? '')),
            ],
        ];
    }

    /** @return array<string, string> */
    private static function fromBlocks(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $content = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['slot'] ?? null) === 'contact_hero') {
                $content['hero_body'] = trim((string) ($block['content'] ?? ''));
            }

            if (($block['slot'] ?? null) === 'contact_details') {
                $content['details_body'] = trim((string) ($block['content'] ?? ''));
            }
        }

        if ($content !== []) {
            return array_filter($content, static fn (string $value): bool => $value !== '');
        }

        $legacy = collect($blocks)->first(fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === 'rich_text');

        if (! is_array($legacy)) {
            return [];
        }

        $paragraphs = preg_split('/\R{2,}/u', trim((string) ($legacy['content'] ?? ''))) ?: [];

        return array_filter([
            'hero_body' => trim((string) ($paragraphs[0] ?? '')),
            'details_body' => trim((string) ($paragraphs[1] ?? '')),
        ], static fn (string $value): bool => $value !== '');
    }
}
