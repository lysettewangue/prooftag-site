<?php

declare(strict_types=1);

namespace App\Actions\Centres;

use App\Domain\Exceptions\DomainRuleViolation;
use App\Enums\CentreVerificationStatus;
use App\Models\InspectionCentre;
use App\Models\User;
use App\Support\ContentCache;
use Illuminate\Support\Facades\Gate;

final class ReopenCentre
{
    public function handle(InspectionCentre $centre, User $actor): InspectionCentre
    {
        Gate::forUser($actor)->authorize('reopen', $centre);

        if (! $centre->canTransitionTo(CentreVerificationStatus::Unverified)) {
            throw new DomainRuleViolation('Ce centre ne peut pas être remis à vérifier depuis son état actuel.');
        }

        $centre->forceFill([
            'verification_status' => CentreVerificationStatus::Unverified,
            'last_verified_at' => null,
            'verified_by' => null,
        ])->save();

        ContentCache::flush();

        return $centre->refresh();
    }
}
