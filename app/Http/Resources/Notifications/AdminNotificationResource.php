<?php

namespace App\Http\Resources\Notifications;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AdminNotification
 */
class AdminNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $planName = data_get($this->data, 'plan_name');

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'message' => __('admin_notifications.messages.'.$this->type->value, [
                'center' => $this->organization_name,
                'plan' => is_string($planName) ? $planName : '—',
                'date' => $this->deletionDate(),
            ]),
            'organization_id' => $this->organization_id,
            'organization_name' => $this->organization_name,
            'plan_name' => is_string($planName) ? $planName : null,
            'owner' => data_get($this->data, 'owner'),
            'whatsapp_url' => $this->whatsappUrl(),
            'is_read' => $this->isRead(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }

    /**
     * A wa.me link to the owner with the text prefilled, so the super admin sends it with one tap: "your trial
     * ended, subscribe to continue" for an ended trial, "your data will be deleted on <date>" for a warning.
     * Empty for the other types or without a phone.
     */
    private function whatsappUrl(): ?string
    {
        $phone = data_get($this->data, 'owner.phone');

        $text = match ($this->type) {
            AdminNotificationType::TRIAL_ENDED => __('admin_notifications.trial_ended_whatsapp', ['center' => $this->organization_name]),
            AdminNotificationType::DELETION_WARNING => __('deletions.whatsapp_warning', [
                'center' => $this->organization_name,
                'date' => $this->deletionDate(),
            ]),
            default => null,
        };

        return $text === null || ! is_string($phone) ? null : Organization::whatsappUrl($phone, $text);
    }

    private function deletionDate(): string
    {
        $date = data_get($this->data, 'deletion_date');

        return is_string($date) ? $date : '—';
    }
}
