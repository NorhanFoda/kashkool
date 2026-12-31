<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Organization
 */
class OrganizationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type_label' => $this->type->label(),
            'phone' => $this->phone,
            'created_at' => $this->created_at?->toDateString(),
            'owner' => $this->whenLoaded('owner', fn (): ?array => $this->owner === null ? null : [
                'name' => $this->owner->name,
                'email' => $this->owner->email,
                'phone' => $this->owner->phone,
            ]),
            'subscription' => $this->whenLoaded('subscription', fn (): ?array => $this->subscription === null
                ? null
                : SubscriptionResource::make($this->subscription)->resolve()),
            'suspension' => $this->suspended_at === null ? null : [
                'suspended_at' => $this->suspended_at->toDateString(),
                'reason' => $this->suspension_reason,
                'contact' => $this->suspension_contact,
            ],
            'groups_count' => $this->groups_count,
            'students_count' => $this->students_count,
            'assistants_count' => $this->assistants_count,
            'members' => $this->whenLoaded('users', fn (): array => $this->users
                ->sortBy(fn (User $user): int => $user->isOwner() ? 0 : 1)
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role_label' => $user->role->label(),
                ])
                ->values()
                ->all()),
        ];
    }
}
