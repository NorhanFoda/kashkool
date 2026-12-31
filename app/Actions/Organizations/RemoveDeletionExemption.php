<?php

namespace App\Actions\Organizations;

use App\Models\Organization;

/**
 * Ends an exemption: the center goes back to its normal deletion date (which may already be due).
 */
class RemoveDeletionExemption
{
    public function handle(Organization $organization): bool
    {
        if ($organization->deletion_exempt_until === null) {
            return false;
        }

        $organization->forceFill(['deletion_exempt_until' => null])->save();

        return true;
    }
}
