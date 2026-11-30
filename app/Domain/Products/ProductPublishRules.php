<?php

declare(strict_types=1);

namespace App\Domain\Products;

use App\Enums\ProductCode;

final class ProductPublishRules
{
    /**
     * CT-VERIF must have an outbound URL before it may enter Published.
     */
    public static function mayEnterPublished(ProductCode|string $code, ?string $externalUrl): bool
    {
        $coreCode = $code instanceof ProductCode ? $code : ProductCode::tryFrom($code);

        if ($coreCode === null || ! $coreCode->requiresExternalUrlBeforePublish()) {
            return true;
        }

        return is_string($externalUrl) && $externalUrl !== '';
    }
}
