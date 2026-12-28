<?php

namespace App\Http\Controllers;

use App\Actions\Messages\PrepareChargeReminder;
use App\Enums\MessageStatus;
use App\Models\Charge;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ChargeReminderController extends Controller
{
    /**
     * Prepares the reminder for every guardian of the student and opens the list of payment reminders,
     * where each one has its own WhatsApp button.
     */
    public function store(Charge $charge, PrepareChargeReminder $prepareReminder): RedirectResponse
    {
        $messages = $prepareReminder->handle($charge);
        $ready = $messages->filter(fn ($message): bool => $message->status === MessageStatus::PREPARED)->count();

        if ($messages->isEmpty()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('payments.reminder_none')]);

            return back();
        }

        Inertia::flash('toast', $ready === 0
            ? ['type' => 'error', 'message' => __('payments.reminder_opted_out')]
            : ['type' => 'success', 'message' => trans_choice('payments.reminders_prepared', $ready, ['count' => $ready])]);

        return to_route('messages.index', ['type' => 'payment_reminder']);
    }
}
