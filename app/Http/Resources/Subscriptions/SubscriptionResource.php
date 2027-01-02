<?php

namespace App\Http\Resources\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->displayStatus();

        return [
            'id' => $this->id,
            'plan_name' => $this->plan?->name,
            'organization' => $this->whenLoaded('organization', fn (): array => [
                'id' => $this->organization_id,
                'name' => $this->organization->name,
            ]),
            'status' => $status->value,
            'status_label' => $status->label(),
            'is_trial' => $this->status === SubscriptionStatus::TRIAL,
            'price' => $this->price / 100,
            'discount_ends_at' => $this->discount_ends_at?->toDateString(),
            'starts_at' => $this->starts_at->toDateString(),
            'ends_at' => $this->ends_at->toDateString(),
        ];
    }
}
