<?php

declare(strict_types=1);

namespace App\Actions\Corporate;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

final class UpdateSiteSettings
{
    /** @param array<string, mixed> $data */
    public function handle(SiteSetting $settings, User $actor, array $data): SiteSetting
    {
        Gate::forUser($actor)->authorize('update', $settings);

        $payload = Arr::only($data, [
            'legal_name', 'brand', 'building', 'city', 'country', 'postal_box',
            'telephone', 'email', 'canonical_url',
            'social_linkedin', 'social_facebook', 'social_x', 'social_youtube', 'social_instagram',
            'geo_latitude', 'geo_longitude',
        ]);

        foreach (['legal_name', 'brand', 'building', 'city', 'country', 'postal_box', 'telephone', 'email', 'canonical_url'] as $field) {
            $payload[$field] = trim((string) ($payload[$field] ?? ''));

            if ($payload[$field] === '') {
                throw new DomainRuleViolation("Le champ {$field} est obligatoire.");
            }
        }

        if (filter_var($payload['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainRuleViolation('L’adresse e-mail publique est invalide.');
        }

        $this->assertHttpUrl('Adresse officielle du site', $payload['canonical_url'], false);

        foreach (['social_linkedin', 'social_facebook', 'social_x', 'social_youtube', 'social_instagram'] as $field) {
            $payload[$field] = trim((string) ($payload[$field] ?? '')) ?: null;
            $this->assertHttpUrl('Profil de réseau social', $payload[$field], true);
        }

        foreach (['geo_latitude', 'geo_longitude'] as $field) {
            $payload[$field] = filled($payload[$field] ?? null) ? $payload[$field] : null;
        }

        $settings->fill($payload);
        $settings->save();

        ContentCache::flush();

        return $settings->refresh();
    }

    private function assertHttpUrl(string $label, mixed $value, bool $nullable): void
    {
        if ($nullable && ($value === null || $value === '')) {
            return;
        }

        $url = (string) $value;
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            throw new DomainRuleViolation("{$label} : utilisez une adresse complète commençant par http:// ou https://.");
        }
    }
}
