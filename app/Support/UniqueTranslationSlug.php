<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class UniqueTranslationSlug
{
    /**
     * Build a readable slug and add a numeric suffix only when another record
     * already uses it in the same language.
     *
     * @param  class-string<Model>  $translationModel
     */
    public static function make(
        string $translationModel,
        string $ownerKey,
        int $ownerId,
        string $locale,
        string $candidate,
    ): string {
        $base = Str::slug($candidate);

        if ($base === '') {
            return '';
        }

        $slug = $base;
        $suffix = 2;

        while (
            $translationModel::query()
                ->where('locale', $locale)
                ->where('slug', $slug)
                ->where($ownerKey, '!=', $ownerId)
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
