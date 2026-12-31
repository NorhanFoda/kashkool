<?php

namespace App\Http\Resources\Subscriptions;

use App\Enums\CenterLockReason;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes what CenterAccessQuery returns: the trial banner and the lock screen read the same data.
 */
class CenterAccessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /**
         * @var array{
         *     locked: bool,
         *     reason: CenterLockReason|null,
         *     plan_name: string|null,
         *     trial: array{plan_name: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, days: int, days_left: int}|null,
         *     suspension: array{reason: string|null, contact: string|null}|null,
         *     deletion_date: CarbonImmutable|null,
         * } $access
         */
        $access = $this->resource;

        return [
            'locked' => $access['locked'],
            'reason' => $access['reason']?->value,
            'plan_name' => $access['plan_name'],
            'trial' => $access['trial'] === null ? null : [
                'plan_name' => $access['trial']['plan_name'],
                'starts_at' => $access['trial']['starts_at']->toDateString(),
                'ends_at' => $access['trial']['ends_at']->toDateString(),
                'days' => $access['trial']['days'],
                'days_left' => $access['trial']['days_left'],
            ],
            'suspension' => $access['suspension'],
            'deletion_date' => $access['deletion_date']?->toDateString(),
            'retention_months' => (int) config('kashkool.trial_retention_months'),
            'whatsapp' => $this->whatsapp($request),
        ];
    }

    /**
     * The platform's WhatsApp number as typed locally and as a wa.me link with a first message prefilled.
     *
     * @return array{number: string, url: string}
     */
    private function whatsapp(Request $request): array
    {
        $number = (string) config('kashkool.whatsapp');
        $digits = (string) preg_replace('/\D/', '', $number);
        $international = str_starts_with($digits, '0') ? '20'.substr($digits, 1) : $digits;
        $text = __('subscriptions.whatsapp_text', ['center' => $request->user()?->organization->name ?? '']);

        return [
            'number' => $number,
            'url' => 'https://wa.me/'.$international.'?text='.rawurlencode($text),
        ];
    }
}
