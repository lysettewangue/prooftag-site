<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\InspectionCentre;

final class CentreVisual
{
    public static function imageFor(InspectionCentre $centre): string
    {
        $media = $centre->getFirstMedia('images');

        return $media?->getUrl()
            ?: asset('images/content/technical-inspection/control-centre-ecosystem.webp');
    }

    public static function altFor(InspectionCentre $centre, string $locale): string
    {
        $media = $centre->getFirstMedia('images');

        if ($media === null) {
            return '';
        }

        return $locale === 'en' ? $media->altEn() : $media->altFr();
    }
}
