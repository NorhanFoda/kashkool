<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\MarkAllPresent;
use App\Actions\Attendance\MarkAttendance;
use App\Http\Requests\Attendance\MarkAttendanceRequest;
use App\Models\ClassSession;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    /**
     * Saves silently on success (the page already shows the new state); only a refusal shows a message.
     */
    public function update(MarkAttendanceRequest $request, ClassSession $classSession, Student $student, MarkAttendance $markAttendance): RedirectResponse
    {
        if (! $markAttendance->handle($classSession, $student, $request->status(), $request->user())) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('attendance.not_saved')]);
        }

        return back();
    }

    public function markAllPresent(Request $request, ClassSession $classSession, MarkAllPresent $markAllPresent): RedirectResponse
    {
        $marked = $markAllPresent->handle($classSession, $request->user());

        Inertia::flash('toast', $marked === null
            ? ['type' => 'error', 'message' => __('attendance.not_saved')]
            : ['type' => 'success', 'message' => trans_choice('attendance.all_present', $marked, ['count' => $marked])]);

        return back();
    }
}
