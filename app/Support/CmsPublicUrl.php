<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Locale;
use App\Enums\PageCode;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Resource;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;

final class CmsPublicUrl
{
    public static function forRecord(Model $record, string $locale = Locale::French->value): ?string
    {
        if (method_exists($record, 'isPubliclyVisibleIn') && ! $record->isPubliclyVisibleIn($locale, now())) {
            return null;
        }

        if (self::isDisplayedOnAboutPage($record) && ! self::aboutPageIsVisible($locale)) {
            return null;
        }

        return self::destinationForRecord($record, $locale);
    }

    public static function destinationForRecord(Model $record, string $locale = Locale::French->value): ?string
    {
        if ($record instanceof TeamMember) {
            return self::aboutSection(PageCode::Team, $locale);
        }

        if ($record instanceof Partner) {
            return self::aboutSection(PageCode::Partners, $locale);
        }

        if ($record instanceof Resource) {
            $translation = $record->translationFor($locale);
            $slug = is_object($translation) && filled($translation->slug)
                ? (string) $translation->slug
                : null;

            if ($slug === null) {
                return null;
            }

            $index = PublicPath::localized(
                $locale,
                $locale === Locale::English->value ? 'resources' : 'ressources',
            );

            return $index.'#ressource-'.$slug;
        }

        if ($record instanceof Page && in_array($record->code, [
            PageCode::Organisation,
            PageCode::History,
            PageCode::Team,
            PageCode::Partners,
            PageCode::Careers,
        ], true)) {
            return self::aboutSection($record->code, $locale);
        }

        return PublicPath::for($record, $locale);
    }

    public static function aboutSection(PageCode $section, string $locale = Locale::French->value): string
    {
        $about = PublicPath::localized($locale, PageCode::About->slugs()[$locale]);

        return $about.'#'.$section->value;
    }

    private static function isDisplayedOnAboutPage(Model $record): bool
    {
        if ($record instanceof TeamMember || $record instanceof Partner) {
            return true;
        }

        return $record instanceof Page && in_array($record->code, [
            PageCode::Organisation,
            PageCode::History,
            PageCode::Team,
            PageCode::Partners,
            PageCode::Careers,
        ], true);
    }

    private static function aboutPageIsVisible(string $locale): bool
    {
        return Page::query()
            ->where('code', PageCode::About)
            ->publiclyVisible(now())
            ->forLocale($locale)
            ->exists();
    }
}
