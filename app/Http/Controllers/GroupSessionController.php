<?php

namespace App\Http\Controllers;

use App\Actions\Groups\AddExtraSession;
use App\Actions\Groups\CancelSession;
use App\Actions\Groups\PostponeSession;
use App\Enums\MessageType;
use App\Http\Requests\Groups\ExtraSessionRequest;
use App\Http\Requests\Groups\PostponeSessionRequest;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class GroupSessionController extends Controller
{
    public function store(ExtraSessionRequest $request, Group $group, AddExtraSession $addExtraSession): RedirectResponse
    {
        $prepared = $addExtraSession->handle($group, $request->validated());

        // The guardians still have to be told: open the messages, each with its own WhatsApp button.
        if ($prepared > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.session_added').' '.trans_choice('messages.prepared', $prepared, ['count' => $prepared])]);

            return to_route('messages.index', ['type' => MessageType::SESSION_CHANGE->value]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.session_added')]);

        return back();
    }

    public function cancel(Group $group, ClassSession $classSession, CancelSession $cancelSession): RedirectResponse
    {
        return $this->changed($classSession, $cancelSession->handle($classSession), 'groups.session_cancelled', 'groups.session_not_cancellable');
    }

    public function postpone(PostponeSessionRequest $request, Group $group, ClassSession $classSession, PostponeSession $postponeSession): RedirectResponse
    {
        return $this->changed($classSession, $postponeSession->handle($classSession, $request->validated()), 'groups.session_postponed', 'groups.session_not_postponable');
    }

    /**
     * Leads to the messages of the session when there are guardians to tell, and stays on the page otherwise.
     *
     * @param  int|null  $prepared  Messages ready to send; null when the session could not be changed.
     */
    private function changed(ClassSession $session, ?int $prepared, string $success, string $failure): RedirectResponse
    {
        $message = __($prepared === null ? $failure : $success);

        if ($prepared > 0) {
            $message .= ' '.trans_choice('messages.prepared', $prepared, ['count' => $prepared]);
        }

        Inertia::flash('toast', ['type' => $prepared === null ? 'error' : 'success', 'message' => $message]);

        return $prepared > 0 ? to_route('sessions.messages.index', $session) : back();
    }
}
