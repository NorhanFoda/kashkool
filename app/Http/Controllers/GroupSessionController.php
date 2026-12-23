<?php

namespace App\Http\Controllers;

use App\Actions\Groups\AddExtraSession;
use App\Actions\Groups\CancelSession;
use App\Http\Requests\Groups\ExtraSessionRequest;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class GroupSessionController extends Controller
{
    public function store(ExtraSessionRequest $request, Group $group, AddExtraSession $addExtraSession): RedirectResponse
    {
        $addExtraSession->handle($group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.session_added')]);

        return back();
    }

    public function cancel(Group $group, ClassSession $classSession, CancelSession $cancelSession): RedirectResponse
    {
        $cancelled = $cancelSession->handle($classSession);

        Inertia::flash('toast', [
            'type' => $cancelled ? 'success' : 'error',
            'message' => __($cancelled ? 'groups.session_cancelled' : 'groups.session_not_cancellable'),
        ]);

        return back();
    }
}
