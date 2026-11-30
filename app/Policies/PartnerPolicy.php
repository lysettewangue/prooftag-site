<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Enums\PublicationStatus;
use App\Models\Partner;
use App\Models\User;
use App\Support\StaffAccess;

final class PartnerPolicy
{
    public function viewAny(User $user): bool
    {
        return StaffAccess::canUpdateCommunications($user)
            || StaffAccess::can($user, StaffPermission::Translate)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }

    public function view(User $user, Partner $partner): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return StaffAccess::canUpdateCommunications($user);
    }

    public function update(User $user, Partner $partner): bool
    {
        return StaffAccess::canUpdateCommunications($user);
    }

    public function delete(User $user, Partner $partner): bool
    {
        return StaffAccess::isAdmin($user)
            && in_array($partner->publication_status, [PublicationStatus::Draft, PublicationStatus::Archived], true);
    }

    public function forceDelete(User $user, Partner $partner): bool
    {
        return StaffAccess::isAdmin($user) && $partner->trashed();
    }

    public function restore(User $user, Partner $partner): bool
    {
        return StaffAccess::isAdmin($user);
    }

    public function reorder(User $user): bool
    {
        return StaffAccess::canUpdateCommunications($user);
    }

    public function translate(User $user, Partner $partner): bool
    {
        return StaffAccess::can($user, StaffPermission::Translate);
    }

    public function publish(User $user, Partner $partner): bool
    {
        return StaffAccess::isAdmin($user)
            || $user->hasRole(StaffRole::ReviewerPublisher->value)
            || StaffAccess::can($user, StaffPermission::Publish);
    }
}
