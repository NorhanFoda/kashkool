<?php

namespace App\Http\Resources\Admin;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A trial-only center that is about to be deleted. Needs `deletion_date`, `owner` and `subscriptions.plan` loaded
 * (PendingDeletionsQuery does).
 *
 * @mixin Organization
 */
class PendingDeletionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $date = $this->deletion_date;
        // Only a running exemption counts; one that already ended is history.
        $exemptUntil = $this->deletion_exempt_until;
        $until = $exemptUntil !== null && $exemptUntil->toDateString() >= today()->toDateString() ? $exemptUntil : null;
        $phone = $this->owner?->phone;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'plan_name' => $this->subscriptions->sortByDesc(fn ($period): string => $period->ends_at->toDateString())->first()?->plan?->name,
            'owner' => $this->owner === null ? null : [
                'name' => $this->owner->name,
                'email' => $this->owner->email,
                'phone' => $phone,
            ],
            'deletion_date' => $date?->toDateString(),
            'days_left' => $date === null ? null : max(0, (int) today()->diffInDays($date)),
            'exempt_until' => $until?->toDateString(),
            'whatsapp_warning_url' => $date === null ? null : Organization::whatsappUrl($phone, __('deletions.whatsapp_warning', [
                'center' => $this->name,
                'date' => $date->toDateString(),
            ])),
            'whatsapp_exempt_url' => $until === null ? null : Organization::whatsappUrl($phone, __('deletions.whatsapp_exempt', [
                'center' => $this->name,
                'days' => max(0, (int) today()->diffInDays($until)),
                'until' => $until->toDateString(),
            ])),
        ];
    }
}
