<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\StaffRole;
use App\Models\User;
use App\Support\StaffUsers;
use Illuminate\Support\Facades\Gate;

final class CreateStaffUser
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $actor, array $data): User
    {
        Gate::forUser($actor)->authorize('create', User::class);

        $role = $this->role($data['role'] ?? null);

        if (! StaffUsers::canAssign($actor, $role)) {
            throw new DomainRuleViolation('Vous n’êtes pas autorisé à attribuer ce rôle.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');

        if ($name === '') {
            throw new DomainRuleViolation('Le nom de l’utilisateur est obligatoire.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainRuleViolation('L’adresse e-mail doit être valide.');
        }

        if (User::query()->where('email', $email)->exists()) {
            throw new DomainRuleViolation('Cette adresse e-mail est déjà utilisée.');
        }

        if (strlen($password) < 8) {
            throw new DomainRuleViolation('Le mot de passe doit contenir au moins 8 caractères.');
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $user->assignStaffRole($role);

        return $user->refresh();
    }

    private function role(mixed $value): StaffRole
    {
        try {
            return StaffRole::from((string) $value);
        } catch (\ValueError) {
            throw new DomainRuleViolation('Le rôle doit faire partie des huit rôles autorisés.');
        }
    }
}
