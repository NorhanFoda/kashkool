<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Charge;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The automatic payment reminders of a day: for every unpaid charge that is due in 3 days, due today or was
 * due 2 days ago, one reminder per guardian. The two intervals can be changed per center in the settings
 * (`reminders.before_days`, `reminders.after_days`), and a center that switched payment reminders off gets none.
 * Running it again on the same day adds nothing.
 */
class PreparePaymentReminders
{
    public function __construct(private readonly PrepareChargeReminder $prepareReminder) {}

    /**
     * @param  int|null  $organizationId  Needed outside a request (scheduler), where no user limits the query.
     * @return int How many reminders are newly ready to send.
     */
    public function handle(?CarbonInterface $today = null, ?int $organizationId = null): int
    {
        $today = CarbonImmutable::instance($today ?? today())->startOfDay();
        $prepared = 0;

        $organizations = Organization::query()->when($organizationId, fn ($query, int $id) => $query->whereKey($id))->get();

        foreach ($organizations as $organization) {
            if (! $organization->notificationEnabled(MessageType::PAYMENT_REMINDER)) {
                continue;
            }

            ['before' => $before, 'after' => $after] = $organization->reminderDays();

            $dueDates = array_unique([
                $today->addDays($before)->toDateString(),
                $today->toDateString(),
                $today->subDays($after)->toDateString(),
            ]);

            $charges = Charge::query()
                ->where('organization_id', $organization->id)
                ->unsettled()
                ->where(function ($query) use ($dueDates): void {
                    // whereDate: a date cast is stored with a time part, so a plain whereIn would never match.
                    foreach ($dueDates as $date) {
                        $query->orWhereDate('charges.due_date', $date);
                    }
                })
                ->get();

            foreach ($charges as $charge) {
                $prepared += $this->prepareReminder->handle($charge, $today)
                    ->filter(fn ($message): bool => $message->wasRecentlyCreated && $message->status === MessageStatus::PREPARED)
                    ->count();
            }
        }

        return $prepared;
    }
}
