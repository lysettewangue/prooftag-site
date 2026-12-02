<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Product;
use App\Models\User;
use App\Support\StaffAccess;

final class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return StaffAccess::canUpdateTechnical($user)
            || StaffAccess::can($user, StaffPermission::Translate)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return StaffAccess::canUpdateTechnical($user);
    }

    public function update(User $user, Product $product): bool
    {
        return StaffAccess::canUpdateTechnical($user);
    }

    public function delete(User $user, Product $product): bool
    {
        return StaffAccess::isAdmin($user)
            && ! $product->isCoreProduct()
            && in_array($product->publication_status, [PublicationStatus::Draft, PublicationStatus::Archived], true);
    }

    public function forceDelete(User $user, Product $product): bool
    {
        return StaffAccess::isAdmin($user)
            && ! $product->isCoreProduct()
            && $product->trashed();
    }

    public function restore(User $user, Product $product): bool
    {
        return StaffAccess::isAdmin($user) && ! $product->isCoreProduct();
    }

    public function translate(User $user, Product $product): bool
    {
        return StaffAccess::can($user, StaffPermission::Translate);
    }

    public function publish(User $user, Product $product): bool
    {
        return StaffAccess::isAdmin($user)
            || $user->hasRole(StaffRole::ReviewerPublisher->value);
    }
}
