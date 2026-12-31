<?php

namespace App\Actions\Subscriptions;

use App\Models\Organization;

/**
 * Lifts a manual suspension: the center is governed by its subscription again.
 */
class ResumeOrganization
{
    /**
     * Returns false when the center was not suspended.
     */
    public function handle(Organization $organization): bool
    {
        if (! $organization->isSuspended()) {
            return false;
        }

        $organization->forceFill([
            'suspended_at' => null,
            'suspension_reason' => null,
            'suspension_contact' => null,
        ])->save();

        return true;
    }
}
