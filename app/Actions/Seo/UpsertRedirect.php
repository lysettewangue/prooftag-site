<?php

declare(strict_types=1);

namespace App\Actions\Seo;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;

final class UpsertRedirect
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data, ?Redirect $redirect = null): Redirect
    {
        $payload = $this->normalized($data);

        try {
            if ($redirect === null) {
                Gate::forUser($actor)->authorize('create', Redirect::class);

                $this->assertUnique($payload['from_host'], $payload['from_path']);

                $redirect = Redirect::query()->create($payload);
            } else {
                Gate::forUser($actor)->authorize('update', $redirect);

                $this->assertUnique($payload['from_host'], $payload['from_path'], (int) $redirect->id);

                $redirect->fill($payload)->save();
            }
        } catch (QueryException $exception) {
            throw new DomainRuleViolation('Une redirection existe déjà pour ce domaine et cet ancien chemin.');
        }

        return $redirect->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{from_host: string, from_path: string, to_path: string, status_code: int, is_active: bool}
     */
    private function normalized(array $data): array
    {
        $host = strtolower(trim((string) ($data['from_host'] ?? '')));
        $from = $this->normalizeSourcePath((string) ($data['from_path'] ?? ''));
        $to = trim((string) ($data['to_path'] ?? ''));
        $code = (int) ($data['status_code'] ?? 301);
        $isActive = (bool) ($data['is_active'] ?? true);

        /** @var list<string> $hosts */
        $hosts = config('cms.allowed_redirect_hosts', []);

        if (! in_array($host, $hosts, true)) {
            throw new DomainRuleViolation('Le domaine source ne fait pas partie des domaines autorisés.');
        }

        if ($from === '' || ! str_starts_with($from, '/') || str_starts_with($from, '//')) {
            throw new DomainRuleViolation('L’ancien chemin doit commencer par un seul « / ».');
        }

        if (str_contains($from, '?') || str_contains($from, '#')) {
            throw new DomainRuleViolation('L’ancien chemin ne doit contenir ni paramètres « ? » ni ancre « # ».');
        }

        if ($to === '' || ! str_starts_with($to, '/') || str_starts_with($to, '//')) {
            throw new DomainRuleViolation('La destination doit commencer par un seul « / » et rester sur le site officiel.');
        }

        if (! in_array($code, [301, 302], true)) {
            throw new DomainRuleViolation('Le type doit être une redirection permanente (301) ou temporaire (302).');
        }

        if (strlen($from) > 2048 || strlen($to) > 2048) {
            throw new DomainRuleViolation('Les chemins de redirection ne peuvent pas dépasser 2 048 caractères.');
        }

        foreach (['/admin', '/livewire', '/storage', '/build', '/vendor', '/up'] as $technicalPrefix) {
            if ($from === $technicalPrefix || str_starts_with($from, $technicalPrefix.'/')) {
                throw new DomainRuleViolation('Ce chemin technique ne peut pas être utilisé comme ancienne adresse.');
            }

            if ($to === $technicalPrefix || str_starts_with($to, $technicalPrefix.'/')) {
                throw new DomainRuleViolation('Une redirection publique ne peut pas mener vers cette zone technique.');
            }
        }

        if ($isActive) {
            $this->assertNoLoop($host, $from, $to);
        }

        return [
            'from_host' => $host,
            'from_path' => $from,
            'to_path' => $to,
            'status_code' => $code,
            'is_active' => $isActive,
        ];
    }

    private function normalizeSourcePath(string $path): string
    {
        $path = trim($path);

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    private function assertNoLoop(string $host, string $from, string $to): void
    {
        $canonicalHost = strtolower((string) parse_url((string) config('cms.canonical_host'), PHP_URL_HOST));

        if ($host !== $canonicalHost) {
            return;
        }

        $targetPath = parse_url($to, PHP_URL_PATH);
        $targetPath = is_string($targetPath) ? $this->normalizeSourcePath($targetPath) : '';

        if ($targetPath === $from) {
            throw new DomainRuleViolation('Cette règle créerait une boucle : l’ancienne adresse et la destination sont identiques.');
        }
    }

    private function assertUnique(string $host, string $path, ?int $ignoreId = null): void
    {
        $exists = Redirect::query()
            ->where('from_host', $host)
            ->where('from_path', $path)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw new DomainRuleViolation('Une redirection existe déjà pour ce domaine et cet ancien chemin.');
        }
    }
}
