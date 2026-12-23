<?php

namespace App\Http\Controllers;

use App\Actions\Groups\DeleteGroup;
use App\Actions\Groups\SaveGroup;
use App\Enums\FeeType;
use App\Enums\Weekday;
use App\Http\Requests\Groups\GroupRequest;
use App\Http\Requests\Groups\ShowGroupRequest;
use App\Http\Resources\Groups\ClassSessionResource;
use App\Http\Resources\Groups\GroupResource;
use App\Http\Resources\Groups\GroupSessionResource;
use App\Http\Resources\Groups\GroupStudentResource;
use App\Models\Group;
use App\Queries\Groups\GroupSessionCountsQuery;
use App\Queries\Groups\GroupSessionsQuery;
use App\Queries\Groups\GroupStudentsQuery;
use App\Queries\Groups\ListGroupsQuery;
use App\Queries\Groups\UpcomingSessionsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(ListGroupsQuery $listGroups): Response
    {
        return Inertia::render('groups/Index', [
            'groups' => GroupResource::collection($listGroups())->resolve(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('groups/Create', $this->formOptions());
    }

    public function store(GroupRequest $request, SaveGroup $saveGroup): RedirectResponse
    {
        $saveGroup->handle(new Group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.created')]);

        return to_route('groups.index');
    }

    public function show(
        ShowGroupRequest $request,
        Group $group,
        GroupSessionsQuery $sessions,
        GroupSessionCountsQuery $sessionCounts,
        GroupStudentsQuery $students,
    ): Response {
        $group->load('schedules');
        $status = $request->status();

        return Inertia::render('groups/Show', [
            'group' => (new GroupResource($group))->resolve(),
            'students' => GroupStudentResource::collection($students($group))->resolve(),
            'sessions' => GroupSessionResource::collection($sessions($group, $status))->response()->getData(true),
            'sessionCounts' => $sessionCounts($group),
            'filters' => ['status' => $status->value ?? 'all'],
        ]);
    }

    public function edit(Group $group, UpcomingSessionsQuery $upcomingSessions): Response
    {
        $group->load('schedules');

        return Inertia::render('groups/Edit', [
            ...$this->formOptions(),
            'group' => (new GroupResource($group))->resolve(),
            'upcomingSessions' => ClassSessionResource::collection($upcomingSessions($group))->resolve(),
        ]);
    }

    public function update(GroupRequest $request, Group $group, SaveGroup $saveGroup): RedirectResponse
    {
        $saveGroup->handle($group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.updated')]);

        return to_route('groups.index');
    }

    public function destroy(Group $group, DeleteGroup $deleteGroup): RedirectResponse
    {
        if (! $deleteGroup->handle($group)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('groups.has_students')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.deleted')]);

        return to_route('groups.index');
    }

    /**
     * @return array{weekdays: list<array{value: int, label: string}>, feeTypes: list<array{value: string, label: string}>}
     */
    private function formOptions(): array
    {
        return [
            'weekdays' => Weekday::options(),
            'feeTypes' => FeeType::options(),
        ];
    }
}
