<?php

namespace App\Http\Controllers;

use App\Actions\Exams\AttachExamPaper;
use App\Actions\Exams\RemoveExamPaper;
use App\Http\Requests\Exams\ExamPaperRequest;
use App\Http\Resources\Exams\ExamQuestionResource;
use App\Http\Resources\Exams\ExamResource;
use App\Models\Exam;
use App\Queries\Exams\ExamPaperFileQuery;
use App\Queries\Exams\ListExamQuestionsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The paper of an exam: the printable page of the typed questions and the attached PDF.
 */
class ExamPaperController extends Controller
{
    public function print(Exam $exam, ListExamQuestionsQuery $questions): Response
    {
        $exam->load(['group:id,name', 'organization:id,name']);

        return Inertia::render('exams/Print', [
            'exam' => (new ExamResource($exam))->resolve(),
            'questions' => ExamQuestionResource::collection($questions($exam))->resolve(),
        ]);
    }

    /**
     * The attached PDF, shown in the browser. It is on the private disk, so only this route can reach it, and
     * the exam is found through the tenant scope: another center's exam is a 404.
     */
    public function show(Exam $exam, ExamPaperFileQuery $paperFile): StreamedResponse
    {
        $path = $paperFile($exam);

        abort_if($path === null, 404);

        return Storage::disk(Exam::PAPER_DISK)->response($path, 'exam-'.$exam->id.'.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(ExamPaperRequest $request, Exam $exam, AttachExamPaper $attachPaper): RedirectResponse
    {
        $attachPaper->handle($exam, $request->paperPath(), $request->paperName());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.paper_saved')]);

        return back();
    }

    public function destroy(Exam $exam, RemoveExamPaper $removePaper): RedirectResponse
    {
        $removePaper->handle($exam);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.paper_removed')]);

        return back();
    }
}
