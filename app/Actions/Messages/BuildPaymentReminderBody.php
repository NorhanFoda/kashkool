<?php

namespace App\Actions\Messages;

use App\Enums\MessageType;
use App\Models\Charge;
use App\Models\Message;
use App\Models\Organization;

/**
 * Writes the text of a payment reminder from the organization's template (its own or the built-in one).
 * The charge needs its paid_amount and discount_amount sums, so the text carries what is still owed.
 */
class BuildPaymentReminderBody
{
    public function handle(Charge $charge, Organization $organization): string
    {
        $charge->loadMissing(['enrollment.student', 'enrollment.group']);

        $pounds = $charge->balance() / 100;

        return Message::renderTemplate($organization->messageTemplate(MessageType::PAYMENT_REMINDER), [
            'student' => $charge->enrollment->student->name,
            'group' => $charge->enrollment->group->name,
            'amount' => fmod($pounds, 1.0) === 0.0 ? (string) (int) $pounds : number_format($pounds, 2, '.', ''),
            'due_date' => $charge->due_date->format('d/m/Y'),
            'center' => $organization->name,
        ]);
    }
}
