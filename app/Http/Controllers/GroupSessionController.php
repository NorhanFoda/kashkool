<?php

namespace App\Http\Controllers;

use App\Actions\Groups\AddExtraSession;
use App\Http\Requests\ExtraSessionRequest;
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
}
