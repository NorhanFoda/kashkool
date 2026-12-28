<?php

namespace App\Http\Controllers;

use App\Actions\Exams\SaveGrades;
use App\Http\Requests\Exams\SaveGradesRequest;
use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ExamGradeController extends Controller
{
    public function update(SaveGradesRequest $request, Exam $exam, SaveGrades $saveGrades): RedirectResponse
    {
        $prepared = $saveGrades->handle($exam, $request->scores(), $request->notify());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $prepared > 0
                ? trans_choice('exams.grades_saved_messages', $prepared, ['count' => $prepared])
                : __('exams.grades_saved'),
        ]);

        return back();
    }
}
