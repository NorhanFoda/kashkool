<?php

namespace App\Http\Controllers;

use App\Actions\Messages\PrepareMonthlyReportMessages;
use App\Http\Requests\Reports\ReportMonthRequest;
use App\Models\Student;
use App\Queries\Reports\ReportStudentsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportMessageController extends Controller
{
    /**
     * Prepares the report message of every student on the report (of the chosen group, when one is chosen).
     */
    public function store(ReportMonthRequest $request, ReportStudentsQuery $students, PrepareMonthlyReportMessages $prepareMessages): RedirectResponse
    {
        $prepared = $prepareMessages->handle($students($request->month(), $request->groupId()), $request->month());

        return $this->done($prepared);
    }

    /**
     * Prepares the report message of one student, for each of the guardians.
     */
    public function storeForStudent(ReportMonthRequest $request, Student $student, PrepareMonthlyReportMessages $prepareMessages): RedirectResponse
    {
        return $this->done($prepareMessages->handle([$student], $request->month()));
    }

    private function done(int $prepared): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.prepared', $prepared, ['count' => $prepared])]);

        return back();
    }
}
