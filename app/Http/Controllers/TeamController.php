<?php

namespace App\Http\Controllers;

use App\Actions\Team\CreateAssistant;
use App\Actions\Team\RemoveAssistant;
use App\Http\Requests\Team\AssistantRequest;
use App\Http\Resources\Team\TeamMemberResource;
use App\Queries\Team\TeamMembersQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request, TeamMembersQuery $members): Response
    {
        return Inertia::render('team/Index', [
            'members' => TeamMemberResource::collection($members($request->user()))->resolve(),
        ]);
    }

    public function store(AssistantRequest $request, CreateAssistant $createAssistant): RedirectResponse
    {
        $createAssistant->handle(
            $request->user(),
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('phone'),
            $request->validated('password'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('team.added')]);

        return to_route('team.index');
    }

    public function destroy(Request $request, int $user, RemoveAssistant $removeAssistant): RedirectResponse
    {
        abort_unless($removeAssistant->handle($request->user(), $user), 404);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('team.removed')]);

        return to_route('team.index');
    }
}
