<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Charge;
use App\Models\Message;
use App\Models\Organization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Prepares the payment reminder of one charge: one message per guardian of the student for the given day
 * (today by default). Asking again on the same day returns the same messages instead of making new ones;
 * an unopened message follows the amount still owed, one that was opened, sent or rewritten by hand is
 * left alone. A guardian who opted out gets a skipped row and nothing to send. A charge that is paid in
 * full prepares nothing.
 */
class PrepareChargeReminder
{
    public function __construct(private readonly BuildPaymentReminderBody $buildBody) {}

    /**
     * @return Collection<int, Message> One per guardian: prepared, or skipped for an opted-out guardian.
     */
    public function handle(Charge $charge, ?CarbonInterface $day = null): Collection
    {
        $day = ($day ?? today())->copy()->startOfDay();

        return DB::transaction(function () use ($charge, $day): Collection {
            $current = Charge::query()
                ->whereKey($charge->getKey())
                ->withSum('payments as paid_amount', 'amount')
                ->withSum('payments as discount_amount', 'discount')
                ->with(['enrollment.student.guardians', 'enrollment.group'])
                ->first();

            /** @var Collection<int, Message> $messages */
            $messages = new Collection;

            if ($current === null || $current->balance() === 0) {
                return $messages;
            }

            $organization = Organization::query()->whereKey($current->organization_id)->firstOrFail();
            $student = $current->enrollment->student;
            $body = $this->buildBody->handle($current, $organization);

            foreach ($student->guardians as $guardian) {
                $keys = [
                    'charge_id' => $current->id,
                    'guardian_id' => $guardian->id,
                    'type' => MessageType::PAYMENT_REMINDER,
                    'scheduled_for' => $day,
                ];

                $message = Message::query()->where($keys)->first();

                if ($message === null) {
                    // Set by hand: the scheduler has no signed-in user to take the organization from.
                    $message = new Message([
                        ...$keys,
                        'student_id' => $student->id,
                        'body' => $body,
                        'status' => $guardian->hasOptedOut() ? MessageStatus::SKIPPED : MessageStatus::PREPARED,
                    ]);
                    $message->organization_id = $current->organization_id;
                    $message->save();
                } elseif (! $message->body_edited && $message->status === MessageStatus::PREPARED && $message->body !== $body) {
                    $message->update(['body' => $body]);
                }

                $messages->push($message);
            }

            return $messages;
        });
    }
}
