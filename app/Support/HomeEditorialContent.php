<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Page;

final class HomeEditorialContent
{
    /** @var list<string> */
    private const SLOTS = ['hero', 'products', 'expertises', 'process', 'centres', 'news'];

    /**
     * @return array<string, string>
     */
    public static function forPage(?Page $page, string $locale): array
    {
        $translation = $page?->translationFor($locale);

        return array_replace(
            self::defaults($locale),
            self::fromBlocks(is_object($translation) ? $translation->blocks : null),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(string $locale): array
    {
        /** @var array<string, mixed> $home */
        $home = (array) __('ui.home', locale: $locale);
        $english = $locale === 'en';

        return [
            'hero_eyebrow' => (string) ($home['eyebrow'] ?? ''),
            'hero_title' => (string) __('ui.home_heading', locale: $locale),
            'hero_body' => (string) __('ui.home_body', locale: $locale),
            'products_title' => (string) ($home['products_title'] ?? ($english ? 'Our solutions' : 'Nos solutions')),
            'products_body' => (string) ($home['products_body'] ?? ''),
            'expertises_title' => $english ? 'Our expertise' : 'Nos expertises',
            'expertises_body' => $english
                ? 'A set of technological skills serving safer, more compliant and smarter transport.'
                : 'Un ensemble de compétences technologiques au service d’un transport plus sûr, plus conforme et plus intelligent.',
            'process_title' => $english ? 'Technical inspection ecosystem' : 'Écosystème du contrôle technique',
            'process_body' => $english
                ? 'A digital, fluid and traceable process covering the entire technical inspection value chain in 12 key steps.'
                : 'Un processus digitalisé, fluide et traçable, qui couvre l’ensemble de la chaîne de valeur du contrôle technique en 12 étapes clés.',
            'centres_title' => $english ? 'Inspection centres' : 'Centres de contrôle',
            'centres_body' => $english
                ? 'Find our partner technical inspection centres and easily locate the one nearest to you.'
                : 'Retrouvez nos centres de contrôle technique partenaires et recherchez facilement le plus proche de vous.',
            'news_title' => $english ? 'News & Articles' : 'Actualités & Articles',
            'news_body' => $english
                ? 'Follow our news, innovations, and analysis on technical inspection, road safety, and transport technologies.'
                : 'Suivez nos actualités, nos innovations et nos analyses sur le contrôle technique, la sécurité routière et les technologies du transport.',
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public static function toBlocks(array $state, mixed $existingBlocks): array
    {
        $preserved = collect(is_array($existingBlocks) ? $existingBlocks : [])
            ->filter(fn (mixed $block): bool => is_array($block) && ! in_array($block['slot'] ?? null, self::SLOTS, true))
            ->values()
            ->all();

        $managed = collect(self::SLOTS)->map(function (string $slot) use ($state): array {
            $block = [
                'type' => 'rich_text',
                'slot' => $slot,
                'title' => trim((string) ($state[$slot.'_title'] ?? '')),
                'content' => trim((string) ($state[$slot.'_body'] ?? '')),
            ];

            if ($slot === 'hero') {
                $block['eyebrow'] = trim((string) ($state['hero_eyebrow'] ?? ''));
            }

            return $block;
        })->all();

        return [...$preserved, ...$managed];
    }

    /**
     * @return array<string, string>
     */
    private static function fromBlocks(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $content = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || ! in_array($block['slot'] ?? null, self::SLOTS, true)) {
                continue;
            }

            $slot = (string) $block['slot'];
            $content[$slot.'_title'] = trim((string) ($block['title'] ?? ''));
            $content[$slot.'_body'] = trim((string) ($block['content'] ?? ''));

            if ($slot === 'hero') {
                $content['hero_eyebrow'] = trim((string) ($block['eyebrow'] ?? ''));
            }
        }

        return array_filter($content, static fn (string $value): bool => $value !== '');
    }
}
