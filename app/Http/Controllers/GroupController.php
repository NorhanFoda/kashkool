<?php

namespace App\Http\Controllers;

use App\Actions\Groups\SaveGroup;
use App\Enums\FeeType;
use App\Enums\SessionStatus;
use App\Enums\Weekday;
use App\Http\Requests\GroupRequest;
use App\Http\Resources\GroupResource;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(): Response
    {
        $groups = Group::query()
            ->with('schedules')
            ->withCount('enrollments')
            ->withMin(['classSessions as next_session_date' => fn ($query) => $query
                ->where('status', SessionStatus::SCHEDULED)
                ->where('date', '>=', Carbon::today()->toDateString()),
            ], 'date')
            ->orderBy('name')
            ->get();

        return Inertia::render('groups/Index', [
            'groups' => GroupResource::collection($groups)->resolve(),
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

    public function edit(Group $group): Response
    {
        $group->load('schedules');

        $upcoming = $group->classSessions()
            ->where('status', SessionStatus::SCHEDULED)
            ->where('date', '>=', Carbon::today()->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->limit(8)
            ->get()
            ->map(fn (ClassSession $session): array => [
                'id' => $session->id,
                'date' => $session->date->toDateString(),
                'weekday_label' => Weekday::from($session->date->dayOfWeek)->label(),
                'start_time' => substr($session->start_time, 0, 5),
                'end_time' => substr($session->end_time, 0, 5),
                'source' => $session->source->value,
                'source_label' => $session->source->label(),
            ]);

        return Inertia::render('groups/Edit', [
            ...$this->formOptions(),
            'group' => (new GroupResource($group))->resolve(),
            'upcomingSessions' => $upcoming,
        ]);
    }

    public function update(GroupRequest $request, Group $group, SaveGroup $saveGroup): RedirectResponse
    {
        $saveGroup->handle($group, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('groups.updated')]);

        return to_route('groups.index');
    }

    public function destroy(Group $group): RedirectResponse
    {
        if ($group->enrollments()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('groups.has_students')]);

            return back();
        }

        $group->delete();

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
