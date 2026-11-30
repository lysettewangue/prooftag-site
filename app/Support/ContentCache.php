<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class ContentCache
{
    private const GENERATION_KEY = 'content.generation';

    private const MISSING = '__content_cache_missing__';

    private static ?int $generation = null;

    public static function products(string $locale): string
    {
        return self::key("catalog.products.{$locale}");
    }

    public static function expertises(string $locale): string
    {
        return self::key("catalog.expertises.{$locale}");
    }

    public static function homePage(string $locale): string
    {
        return self::page('home', $locale);
    }

    public static function page(string $code, string $locale): string
    {
        return self::key("pages.{$code}.{$locale}");
    }

    public static function teamMembers(string $locale): string
    {
        return self::key("catalog.team.{$locale}");
    }

    public static function partners(string $locale): string
    {
        return self::key("catalog.partners.{$locale}");
    }

    public static function securityPoints(string $locale): string
    {
        return self::key("catalog.security_points.{$locale}");
    }

    public static function equipment(string $locale): string
    {
        return self::key("catalog.equipment.{$locale}");
    }

    public static function centres(string $locale): string
    {
        return self::key("catalog.centres.{$locale}");
    }

    public static function resources(string $locale): string
    {
        return self::key("catalog.resources.{$locale}");
    }

    public static function posts(string $locale): string
    {
        return self::key("catalog.posts.{$locale}");
    }

    public static function careers(string $locale): string
    {
        return self::key("catalog.careers.{$locale}");
    }

    public static function sitemap(): string
    {
        return self::key('seo.sitemap');
    }

    public static function publicHeader(string $locale): string
    {
        return self::key("layout.header.{$locale}");
    }

    public static function publicFooter(string $locale): string
    {
        return self::key("layout.footer.{$locale}");
    }

    public static function dashboardMetrics(int $userId, string $accessFingerprint): string
    {
        return self::key("admin.dashboard.{$userId}.{$accessFingerprint}");
    }

    /**
     * Cache integer ids only — never Eloquent models (file store can unserialize as __PHP_Incomplete_Class).
     *
     * @param  callable(): list<int>  $resolver
     * @return list<int>
     */
    public static function rememberIds(string $key, callable $resolver): array
    {
        $cached = Cache::get($key, self::MISSING);

        if (is_array($cached)) {
            return array_values(array_map(
                static fn (mixed $id): int => (int) $id,
                $cached,
            ));
        }

        if ($cached !== self::MISSING) {
            Cache::forget($key);
        }

        $ids = $resolver();

        Cache::put($key, $ids, (int) config('cms.cache_ttl', 3600));

        return $ids;
    }

    /**
     * @param  callable(): (?int)  $resolver
     */
    public static function rememberNullableId(string $key, callable $resolver): ?int
    {
        $cached = Cache::get($key, self::MISSING);

        if ($cached === null) {
            return null;
        }

        if (is_int($cached) || (is_string($cached) && ctype_digit($cached))) {
            return (int) $cached;
        }

        if ($cached !== self::MISSING) {
            Cache::forget($key);
        }

        $id = $resolver();

        Cache::put($key, $id, (int) config('cms.cache_ttl', 3600));

        return $id;
    }

    public static function flush(): void
    {
        Cache::add(self::GENERATION_KEY, 1, now()->addYears(10));
        $generation = Cache::increment(self::GENERATION_KEY);

        if (! is_int($generation)) {
            $generation = ((int) Cache::get(self::GENERATION_KEY, 1)) + 1;
            Cache::forever(self::GENERATION_KEY, $generation);
        }

        self::$generation = $generation;
    }

    private static function key(string $suffix): string
    {
        return 'content.v'.self::generation().'.'.$suffix;
    }

    private static function generation(): int
    {
        if (self::$generation !== null) {
            return self::$generation;
        }

        $generation = Cache::get(self::GENERATION_KEY, 1);

        self::$generation = is_numeric($generation) ? max(1, (int) $generation) : 1;

        return self::$generation;
    }
}
