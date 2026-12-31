<?php

namespace App\Actions\Subscriptions;

use App\Models\Organization;

/**
 * Stops the account of a center by hand, whatever its subscription says. The reason and the contact details are
 * kept to be shown to the center. Suspending again only changes them; the first date stays.
 */
class SuspendOrganization
{
    public function handle(Organization $organization, ?string $reason, ?string $contact): void
    {
        $organization->forceFill([
            'suspended_at' => $organization->suspended_at ?? now(),
            'suspension_reason' => $reason,
            'suspension_contact' => $contact,
        ])->save();
    }
}
