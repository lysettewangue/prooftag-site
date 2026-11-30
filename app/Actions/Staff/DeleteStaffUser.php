<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Models\User;
use App\Support\StaffUsers;
use Illuminate\Support\Facades\Gate;

final class DeleteStaffUser
{
    public function handle(User $staff, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $staff);

        if (StaffUsers::isLastSuperAdmin($staff)) {
            throw new DomainRuleViolation('Le dernier super administrateur ne peut pas être supprimé.');
        }

        if ($actor->is($staff)) {
            throw new DomainRuleViolation('Vous ne pouvez pas supprimer votre propre compte.');
        }

        $staff->delete();
    }
}
