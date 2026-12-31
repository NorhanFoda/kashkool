<?php

namespace App\Http\Resources\Notifications;

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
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
     * For an ended trial: a wa.me link to the owner with the text "your trial ended, subscribe to continue"
     * prefilled, so the super admin sends it with one tap. Empty for the other types or without a phone.
     */
    private function whatsappUrl(): ?string
    {
        $phone = data_get($this->data, 'owner.phone');

        if ($this->type !== AdminNotificationType::TRIAL_ENDED || ! is_string($phone)) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return null;
        }

        $international = str_starts_with($digits, '0') ? '20'.substr($digits, 1) : $digits;
        $text = __('admin_notifications.trial_ended_whatsapp', ['center' => $this->organization_name]);

        return 'https://wa.me/'.$international.'?text='.rawurlencode($text);
    }
}
