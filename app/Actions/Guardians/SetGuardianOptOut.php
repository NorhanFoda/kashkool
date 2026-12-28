<?php

namespace App\Actions\Guardians;

use App\Enums\MessageStatus;
use App\Models\Guardian;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Records that a guardian asked to stop receiving messages (or asked to receive them again).
 *
 * Opting out takes effect at once on everything not yet opened: the guardian's prepared messages become
 * skipped, so there is nothing left to send. Opened or sent messages are history and stay as they are.
 * Opting back in does not bring skipped messages back; they were about the past.
 */
class SetGuardianOptOut
{
    public function handle(Guardian $guardian, bool $optedOut): void
    {
        DB::transaction(function () use ($guardian, $optedOut): void {
            if ($optedOut) {
                // Asking twice keeps the date of the first request.
                $guardian->update(['opted_out_at' => $guardian->opted_out_at ?? now()]);

                Message::query()
                    ->where('guardian_id', $guardian->id)
                    ->where('status', MessageStatus::PREPARED)
                    ->update(['status' => MessageStatus::SKIPPED]);

                return;
            }

            $guardian->update(['opted_out_at' => null]);
        });
    }
}
