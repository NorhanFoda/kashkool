<?php

namespace App\Http\Controllers;

use App\Actions\Students\SaveStudent;
use App\Actions\Students\ToggleStudentStatus;
use App\Enums\PlanLimit;
use App\Enums\StudentStatus;
use App\Http\Requests\Students\StudentRequest;
use App\Http\Resources\Groups\GroupOptionResource;
use App\Http\Resources\Students\StudentResource;
use App\Models\Student;
use App\Queries\Groups\GroupOptionsQuery;
use App\Queries\Students\ListStudentsQuery;
use App\Queries\Subscriptions\PlanUsageQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request, ListStudentsQuery $listStudents, PlanUsageQuery $planUsage): Response
    {
        $search = trim($request->string('q')->toString());
        $filter = $request->string('status', StudentStatus::ACTIVE->value)->toString();

        return Inertia::render('students/Index', [
            'students' => StudentResource::collection($listStudents(['search' => $search, 'status' => $filter]))
                ->response()
                ->getData(true),
            'filters' => ['q' => $search, 'status' => $filter],
            'usage' => $planUsage((int) $request->user()?->organization_id, PlanLimit::STUDENTS),
        ]);
    }

    public function create(Request $request, GroupOptionsQuery $groupOptions, PlanUsageQuery $planUsage): Response
    {
        return Inertia::render('students/Create', [
            'groups' => GroupOptionResource::collection($groupOptions(activeOnly: true))->resolve(),
            'usage' => $planUsage((int) $request->user()?->organization_id, PlanLimit::STUDENTS),
        ]);
    }

    public function store(StudentRequest $request, SaveStudent $saveStudent): RedirectResponse
    {
        $saveStudent->handle(new Student, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('students.created')]);

        return to_route('students.index');
    }

    public function edit(Student $student, GroupOptionsQuery $groupOptions): Response
    {
        $student->load(['guardians', 'activeEnrollments.group']);

        return Inertia::render('students/Edit', [
            'student' => (new StudentResource($student))->resolve(),
            'groups' => GroupOptionResource::collection($groupOptions(activeOnly: true))->resolve(),
        ]);
    }

    public function update(StudentRequest $request, Student $student, SaveStudent $saveStudent): RedirectResponse
    {
        $saveStudent->handle($student, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('students.updated')]);

        return to_route('students.index');
    }

    public function toggleStatus(Student $student, ToggleStudentStatus $toggleStatus): RedirectResponse
    {
        $toggleStatus->handle($student);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $student->status === StudentStatus::ACTIVE ? __('students.activated') : __('students.deactivated'),
        ]);

        return back();
    }
}
