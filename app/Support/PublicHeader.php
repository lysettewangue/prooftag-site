<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Locale;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class PublicHeader
{
    /**
     * @return array{
     *     telephone: string|null,
     *     telephone_uri: string|null,
     *     email: string|null,
     *     location: string,
     *     logo_url: string,
     *     logo_alt: string
     * }
     */
    public function forLocale(string $locale): array
    {
        $locale = $locale === Locale::English->value ? Locale::English->value : Locale::French->value;

        return Cache::remember(
            ContentCache::publicHeader($locale),
            (int) config('cms.cache_ttl', 3600),
            fn (): array => $this->resolve($locale),
        );
    }

    /**
     * @return array{
     *     telephone: string|null,
     *     telephone_uri: string|null,
     *     email: string|null,
     *     location: string,
     *     logo_url: string,
     *     logo_alt: string
     * }
     */
    private function resolve(string $locale): array
    {
        $settings = Schema::hasTable('site_settings')
            ? SiteSetting::query()->with('media')->find(1)
            : null;

        $telephone = $settings?->telephone;
        $logo = $settings?->getFirstMedia('images');
        $logoUrl = $logo?->getUrl() ?: asset('images/brand/logo.png');
        $logoAlt = $locale === Locale::English->value ? $logo?->altEn() : $logo?->altFr();

        return [
            'telephone' => $telephone,
            'telephone_uri' => filled($telephone) ? $this->telephoneUri((string) $telephone) : null,
            'email' => $settings?->email,
            'location' => trans('ui.header.location'),
            'logo_url' => $logoUrl,
            'logo_alt' => filled($logoAlt) ? (string) $logoAlt : ($settings?->brand ?: (string) config('app.name')),
        ];
    }

    private function telephoneUri(string $telephone): ?string
    {
        $uri = preg_replace('/(?!^\+)[^0-9]/', '', $telephone);

        return filled($uri) ? 'tel:'.$uri : null;
    }
}
