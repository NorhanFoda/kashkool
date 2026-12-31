<?php

namespace App\Actions\Notifications;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;

/**
 * Records one notification for the super admin. A center produces each type once: asking again returns the
 * notification that already exists. The owner's contact details are added so the super admin can follow up.
 */
class CreateAdminNotification
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Organization $organization, AdminNotificationType $type, array $data = []): AdminNotification
    {
        $owner = $organization->owner;

        return AdminNotification::query()->firstOrCreate(
            ['organization_id' => $organization->id, 'type' => $type],
            [
                'organization_name' => $organization->name,
                'data' => [
                    ...$data,
                    'owner' => $owner === null ? null : ['name' => $owner->name, 'email' => $owner->email, 'phone' => $owner->phone],
                ],
            ],
        );
    }
}
