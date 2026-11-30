<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\StaffRole;
use App\Models\User;
use App\Support\StaffUsers;
use Illuminate\Support\Facades\Gate;

final class UpdateStaffUser
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $staff, User $actor, array $data): User
    {
        Gate::forUser($actor)->authorize('update', $staff);

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);

            if ($name === '') {
                throw new DomainRuleViolation('Le nom de l’utilisateur est obligatoire.');
            }

            $staff->name = $name;
        }

        if (array_key_exists('email', $data)) {
            $email = strtolower(trim((string) $data['email']));

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new DomainRuleViolation('L’adresse e-mail doit être valide.');
            }

            if (User::query()->where('email', $email)->where('id', '!=', $staff->id)->exists()) {
                throw new DomainRuleViolation('Cette adresse e-mail est déjà utilisée.');
            }

            $staff->email = $email;
        }

        if (array_key_exists('password', $data) && filled($data['password'])) {
            $password = (string) $data['password'];

            if (strlen($password) < 8) {
                throw new DomainRuleViolation('Le mot de passe doit contenir au moins 8 caractères.');
            }

            $staff->password = $password;
        }

        $staff->save();

        if (array_key_exists('role', $data) && filled($data['role'])) {
            $role = $this->role($data['role']);

            if (! StaffUsers::canAssign($actor, $role)) {
                throw new DomainRuleViolation('Vous n’êtes pas autorisé à attribuer ce rôle.');
            }

            if (StaffUsers::isLastSuperAdmin($staff) && $role !== StaffRole::SuperAdmin) {
                throw new DomainRuleViolation('Le dernier super administrateur ne peut pas être rétrogradé.');
            }

            $staff->assignStaffRole($role);
        }

        return $staff->refresh();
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
