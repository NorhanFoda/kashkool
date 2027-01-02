<?php

namespace App\Http\Controllers;

use App\Actions\Groups\DeleteGroup;
use App\Actions\Groups\SaveGroup;
use App\Actions\Groups\ToggleGroupStatus;
use App\Actions\Groups\UpdateGroup;
use App\Enums\FeeType;
use App\Enums\MessageType;
use App\Enums\PlanLimit;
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
use App\Queries\Subscriptions\PlanUsageQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request, ListGroupsQuery $listGroups, PlanUsageQuery $planUsage): Response
    {
        return Inertia::render('groups/Index', [
            'groups' => GroupResource::collection($listGroups())->resolve(),
            'usage' => $planUsage((int) $request->user()?->organization_id, PlanLimit::GROUPS),
        ]);
    }

    public function create(Request $request, PlanUsageQuery $planUsage): Response
    {
        return Inertia::render('groups/Create', [
            ...$this->formOptions(),
            'usage' => $planUsage((int) $request->user()?->organization_id, PlanLimit::GROUPS),
        ]);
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

    public function update(GroupRequest $request, Group $group, UpdateGroup $updateGroup): RedirectResponse
    {
        return $this->changed($updateGroup->handle($group, $request->validated()), 'groups.updated', to_route('groups.index'));
    }

    public function toggleStatus(Group $group, ToggleGroupStatus $toggleStatus): RedirectResponse
    {
        $prepared = $toggleStatus->handle($group);

        return $this->changed($prepared, $group->isActive() ? 'groups.activated' : 'groups.deactivated', back());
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
     * When there are guardians to tell, opens the messages, each with its own WhatsApp button.
     *
     * @param  int  $prepared  Messages ready to send.
     */
    private function changed(int $prepared, string $success, RedirectResponse $otherwise): RedirectResponse
    {
        $message = __($success);

        if ($prepared > 0) {
            $message .= ' '.trans_choice('messages.prepared', $prepared, ['count' => $prepared]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $prepared > 0 ? to_route('messages.index', ['type' => MessageType::GROUP_CHANGE->value]) : $otherwise;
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
