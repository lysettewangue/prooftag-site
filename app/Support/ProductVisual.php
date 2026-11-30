<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Locale;
use App\Enums\ProductCode;
use App\Models\Product;

final class ProductVisual
{
    public static function imageFor(Product $product): string
    {
        $custom = $product->getFirstMediaUrl('images');

        return $custom !== '' ? $custom : asset(self::defaultPath($product->code));
    }

    public static function altFor(Product $product, string $locale): string
    {
        $media = $product->getFirstMedia('images');

        if ($media === null) {
            return $product->public_name;
        }

        $alt = $locale === Locale::English->value
            ? ($media->altEn() ?: $media->altFr())
            : ($media->altFr() ?: $media->altEn());

        return $alt !== '' ? $alt : $product->public_name;
    }

    public static function defaultPath(ProductCode|string $code): string
    {
        $value = $code instanceof ProductCode ? $code : ProductCode::tryFrom($code);

        if ($value === null) {
            return 'images/content/products/products-solutions-hero-v5.webp';
        }

        return match ($value) {
            ProductCode::CertidocsCt => 'images/content/products/certidocs-ct-card.webp',
            ProductCode::CertidocsCtReporting => 'images/content/products/certidocs-reporting-card.webp',
            ProductCode::CtVerif => 'images/content/products/ct-verif-card.webp',
            ProductCode::Doser => 'images/content/products/doser-card.webp',
            ProductCode::VideoEnforcement => 'images/content/products/video-enforcement-card.webp',
        };
    }
}
