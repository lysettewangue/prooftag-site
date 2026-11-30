<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Enums\PublicationStatus;
use App\Models\Resource;
use App\Models\User;
use App\Support\StaffAccess;

final class ResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return StaffAccess::canUpdateTechnical($user)
            || StaffAccess::can($user, StaffPermission::Translate)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }

    public function view(User $user, Resource $resource): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return StaffAccess::canUpdateTechnical($user);
    }

    public function update(User $user, Resource $resource): bool
    {
        return StaffAccess::canUpdateTechnical($user);
    }

    public function delete(User $user, Resource $resource): bool
    {
        return StaffAccess::isAdmin($user)
            && in_array($resource->publication_status, [PublicationStatus::Draft, PublicationStatus::Archived], true);
    }

    public function forceDelete(User $user, Resource $resource): bool
    {
        return StaffAccess::isAdmin($user) && $resource->trashed();
    }

    public function restore(User $user, Resource $resource): bool
    {
        return StaffAccess::isAdmin($user);
    }

    public function reorder(User $user): bool
    {
        return StaffAccess::canUpdateTechnical($user);
    }

    public function translate(User $user, Resource $resource): bool
    {
        return StaffAccess::can($user, StaffPermission::Translate);
    }

    public function publish(User $user, Resource $resource): bool
    {
        return StaffAccess::isAdmin($user)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }
}
