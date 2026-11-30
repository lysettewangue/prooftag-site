<?php

declare(strict_types=1);

namespace App\Support;

use Filament\Support\Colors\Color;

/**
 * Shared PROOFTAG-CATIS interface palette.
 *
 * These values mirror the public design tokens in resources/css/app.css so
 * the administration and the public website always use the same brand.
 */
final class BrandPalette
{
    public const Azure = '#0E6697';

    public const Cyan = '#00AEFE';

    public const Paper = '#FFFFFF';

    public const AzureDeep = '#0A557C';

    public const AzureDark = '#061E4E';

    public const AzureSoft = '#E6F6FC';

    public const AzurePale = '#F2F8FC';

    public const AzureMist = '#F7F9FB';

    public const Ink = '#12222B';

    public const Muted = '#55646D';

    public const Line = '#D6DDE1';

    public const Success = '#146C43';

    public const Warning = '#C95037';

    public const Danger = '#B42318';

    /**
     * @return array<int, string>
     */
    public static function filamentPrimary(): array
    {
        return Color::generateV3Palette(self::Azure);
    }

    /**
     * @return array<int, string>
     */
    public static function filamentSuccess(): array
    {
        return Color::generateV3Palette(self::Success);
    }

    /**
     * @return array<int, string>
     */
    public static function filamentWarning(): array
    {
        return Color::generateV3Palette(self::Warning);
    }

    /**
     * @return array<int, string>
     */
    public static function filamentDanger(): array
    {
        return Color::generateV3Palette(self::Danger);
    }
}
