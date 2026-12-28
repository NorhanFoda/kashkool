<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Charge;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Puts a hand-edited message back to the text the center's template gives today.
 */
class ResetMessageBody
{
    public function __construct(
        private readonly BuildAttendanceMessageBody $buildBody,
        private readonly BuildPaymentReminderBody $buildReminderBody,
    ) {}

    /**
     * @return bool False when the message can no longer be reset (sent, skipped or not about a session or a charge).
     */
    public function handle(Message $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $current = Message::query()
                ->whereKey($message->getKey())
                ->with(['student', 'classSession.group', 'organization'])
                ->lockForUpdate()
                ->first();

            if ($current === null
                || ! in_array($current->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true)
                || $current->student_id === null) {
                return false;
            }

            $body = $current->charge_id !== null ? $this->reminderBody($current) : $this->attendanceBody($current);

            if ($body === null) {
                return false;
            }

            $current->update(['body' => $body, 'body_edited' => false]);

            return true;
        });
    }

    private function attendanceBody(Message $message): ?string
    {
        if ($message->class_session_id === null) {
            return null;
        }

        return $this->buildBody->handle($message->type, $message->classSession, $message->student, $message->organization);
    }

    private function reminderBody(Message $message): ?string
    {
        $charge = Charge::query()
            ->whereKey($message->charge_id)
            ->withSum('payments as paid_amount', 'amount')
            ->withSum('payments as discount_amount', 'discount')
            ->first();

        return $charge === null || $charge->balance() === 0 ? null : $this->buildReminderBody->handle($charge, $message->organization);
    }
}
