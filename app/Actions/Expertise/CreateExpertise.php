<?php

declare(strict_types=1);

namespace App\Actions\Expertise;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\PublicationStatus;
use App\Models\Expertise;
use App\Models\User;
use App\Support\ContentCache;
use App\Support\LucideIcon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class CreateExpertise
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): Expertise
    {
        Gate::forUser($actor)->authorize('create', Expertise::class);

        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw new DomainRuleViolation('Le titre français de l’expertise est obligatoire.');
        }

        $sortOrder = ((int) Expertise::withTrashed()->max('sort_order')) + 1;

        if ($sortOrder > 255) {
            throw new DomainRuleViolation('Le nombre maximal d’expertises a été atteint.');
        }

        $icon = trim((string) ($data['icon'] ?? ''));

        if ($icon !== '' && ! LucideIcon::exists($icon)) {
            throw new DomainRuleViolation('L’icône sélectionnée n’est pas disponible sur le site.');
        }

        $expertise = Expertise::query()->create([
            'code' => $this->uniqueCode($title),
            'sort_order' => $sortOrder,
            'icon' => $icon !== '' ? $icon : null,
            'publication_status' => PublicationStatus::Draft,
        ]);

        ContentCache::flush();

        return $expertise;
    }

    private function uniqueCode(string $title): string
    {
        $fragment = (string) Str::of(Str::ascii($title))
            ->upper()->replaceMatches('/[^A-Z0-9]+/', '_')->trim('_')->limit(190, '');
        $base = 'CUSTOM_'.($fragment !== '' ? $fragment : 'EXPERTISE');
        $candidate = $base;
        $suffix = 2;

        while (Expertise::withTrashed()->where('code', $candidate)->exists()) {
            $candidate = $base.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
