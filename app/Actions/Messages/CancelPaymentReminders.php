<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Charge;
use App\Models\Message;

/**
 * Reminders stop once a charge is paid: the ones nobody opened yet are removed. Opened or sent ones are history.
 */
class CancelPaymentReminders
{
    /**
     * @return int How many reminders were removed.
     */
    public function handle(Charge $charge): int
    {
        return Message::query()
            ->where('charge_id', $charge->id)
            ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
            ->delete();
    }
}
