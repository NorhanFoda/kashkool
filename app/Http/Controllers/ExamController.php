<?php

namespace App\Http\Controllers;

use App\Actions\Exams\DeleteExam;
use App\Actions\Exams\SaveExam;
use App\Http\Requests\Exams\ExamRequest;
use App\Http\Requests\Exams\ListExamsRequest;
use App\Http\Resources\Exams\ExamResource;
use App\Http\Resources\Exams\ExamStudentResource;
use App\Http\Resources\Groups\GroupOptionResource;
use App\Models\Exam;
use App\Queries\Exams\ExamRosterQuery;
use App\Queries\Exams\ListExamsQuery;
use App\Queries\Groups\GroupOptionsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExamController extends Controller
{
    public function index(ListExamsRequest $request, ListExamsQuery $exams, GroupOptionsQuery $groups): Response
    {
        return Inertia::render('exams/Index', [
            'exams' => ExamResource::collection($exams(['group' => $request->groupId()]))->response()->getData(true),
            'groups' => GroupOptionResource::collection($groups())->resolve(),
            'filters' => ['group_id' => $request->groupId()],
        ]);
    }

    public function create(Request $request, GroupOptionsQuery $groups): Response
    {
        return Inertia::render('exams/Create', [
            'groups' => GroupOptionResource::collection($groups())->resolve(),
            'group_id' => $request->integer('group_id') ?: null,
        ]);
    }

    public function store(ExamRequest $request, SaveExam $saveExam): RedirectResponse
    {
        $exam = $saveExam->handle(new Exam, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.created')]);

        return to_route('exams.show', $exam);
    }

    public function show(Exam $exam, ExamRosterQuery $roster): Response
    {
        $exam->load('group:id,name');

        return Inertia::render('exams/Show', [
            'exam' => (new ExamResource($exam))->resolve(),
            'students' => ExamStudentResource::collection($roster($exam))->resolve(),
        ]);
    }

    public function edit(Exam $exam): Response
    {
        $exam->load('group:id,name');

        return Inertia::render('exams/Edit', [
            'exam' => (new ExamResource($exam))->resolve(),
        ]);
    }

    public function update(ExamRequest $request, Exam $exam, SaveExam $saveExam): RedirectResponse
    {
        $saveExam->handle($exam, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.updated')]);

        return to_route('exams.show', $exam);
    }

    public function destroy(Exam $exam, DeleteExam $deleteExam): RedirectResponse
    {
        $deleteExam->handle($exam);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.deleted')]);

        return to_route('exams.index');
    }
}
