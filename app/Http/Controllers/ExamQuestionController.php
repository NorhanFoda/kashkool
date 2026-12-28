<?php

namespace App\Http\Controllers;

use App\Actions\Exams\DeleteExamQuestion;
use App\Actions\Exams\MoveExamQuestion;
use App\Actions\Exams\SaveExamQuestion;
use App\Http\Requests\Exams\ExamQuestionRequest;
use App\Http\Requests\Exams\MoveExamQuestionRequest;
use App\Http\Resources\Exams\ExamQuestionResource;
use App\Http\Resources\Exams\ExamResource;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Queries\Exams\ListExamQuestionsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ExamQuestionController extends Controller
{
    public function index(Exam $exam, ListExamQuestionsQuery $questions): Response
    {
        $exam->load('group:id,name');

        return Inertia::render('exams/Questions', [
            'exam' => (new ExamResource($exam))->resolve(),
            'questions' => ExamQuestionResource::collection($questions($exam))->resolve(),
        ]);
    }

    public function store(ExamQuestionRequest $request, Exam $exam, SaveExamQuestion $saveQuestion): RedirectResponse
    {
        $saveQuestion->handle($exam, new ExamQuestion, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.question_added')]);

        return back();
    }

    public function update(ExamQuestionRequest $request, Exam $exam, ExamQuestion $question, SaveExamQuestion $saveQuestion): RedirectResponse
    {
        $saveQuestion->handle($exam, $question, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.question_updated')]);

        return back();
    }

    public function move(MoveExamQuestionRequest $request, Exam $exam, ExamQuestion $question, MoveExamQuestion $moveQuestion): RedirectResponse
    {
        $moveQuestion->handle($question, $request->direction());

        return back();
    }

    public function destroy(Exam $exam, ExamQuestion $question, DeleteExamQuestion $deleteQuestion): RedirectResponse
    {
        $deleteQuestion->handle($question);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.question_deleted')]);

        return back();
    }
}
