<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ExpertiseCode;
use App\Models\Expertise;

/**
 * Static premium visuals for public expertise surfaces (hub + detail).
 */
final class ExpertiseVisual
{
    public static function hubImage(): string
    {
        return asset('images/content/expertise/hub.jpg');
    }

    public static function imageFor(Expertise|ExpertiseCode|string $expertise): string
    {
        if ($expertise instanceof Expertise) {
            $custom = $expertise->getFirstMediaUrl('images');

            if ($custom !== '') {
                return $custom;
            }
        }

        $code = self::code($expertise);

        $file = match ($code) {
            ExpertiseCode::ResearchDevelopment->value => 'research-development.jpg',
            ExpertiseCode::TechnicalSupport->value => 'technical-support.jpg',
            ExpertiseCode::DataAnalysisReporting->value => 'data-analysis-reporting.jpg',
            ExpertiseCode::DocumentSecurity->value => 'document-security.jpg',
            ExpertiseCode::RoadSafetyPrevention->value => 'road-safety-prevention.jpg',
            default => 'hub.jpg',
        };

        return asset('images/content/expertise/'.$file);
    }

    public static function iconFor(Expertise|ExpertiseCode|string $expertise): string
    {
        if ($expertise instanceof Expertise) {
            $customIcon = trim((string) $expertise->icon);

            if ($customIcon !== '' && LucideIcon::exists($customIcon)) {
                return $customIcon;
            }
        }

        $code = self::code($expertise);

        return match ($code) {
            ExpertiseCode::ResearchDevelopment->value => 'cpu',
            ExpertiseCode::TechnicalSupport->value => 'clipboard-check',
            ExpertiseCode::DataAnalysisReporting->value => 'database',
            ExpertiseCode::DocumentSecurity->value => 'shield-check',
            ExpertiseCode::RoadSafetyPrevention->value => 'route',
            default => 'badge-check',
        };
    }

    public static function altFor(Expertise $expertise, string $locale): string
    {
        $media = $expertise->getFirstMedia('images');
        $customAlt = $media?->getCustomProperty('alt.'.$locale);

        if (is_string($customAlt) && trim($customAlt) !== '') {
            return trim($customAlt);
        }

        $translation = $expertise->translationFor($locale);

        return is_object($translation) && filled($translation->title)
            ? (string) $translation->title
            : ($expertise->coreCode()?->titles()[$locale] ?? $expertise->codeValue());
    }

    private static function code(Expertise|ExpertiseCode|string $expertise): string
    {
        if ($expertise instanceof Expertise) {
            return $expertise->codeValue();
        }

        if ($expertise instanceof ExpertiseCode) {
            return $expertise->value;
        }

        return $expertise;
    }
}
