<?php

namespace App\Http\Controllers;

use App\Actions\Students\EndEnrollment;
use App\Actions\Students\EnrollStudent;
use App\Actions\Students\UpdateEnrollmentFee;
use App\Http\Requests\Students\EnrollStudentRequest;
use App\Http\Requests\Students\UpdateEnrollmentFeeRequest;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StudentEnrollmentController extends Controller
{
    public function store(EnrollStudentRequest $request, Student $student, EnrollStudent $enrollStudent): RedirectResponse
    {
        $enrollment = $enrollStudent->handle($student, (int) $request->validated('group_id'), $request->validated('custom_fee'));

        Inertia::flash('toast', [
            'type' => $enrollment !== null ? 'success' : 'error',
            'message' => __($enrollment !== null ? 'students.enrolled' : 'students.already_enrolled'),
        ]);

        return back();
    }

    public function update(UpdateEnrollmentFeeRequest $request, Student $student, Enrollment $enrollment, UpdateEnrollmentFee $updateFee): RedirectResponse
    {
        $updated = $updateFee->handle($enrollment, $request->validated('custom_fee'));

        Inertia::flash('toast', [
            'type' => $updated ? 'success' : 'error',
            'message' => __($updated ? 'students.fee_updated' : 'students.enrollment_ended_already'),
        ]);

        return back();
    }

    public function destroy(Student $student, Enrollment $enrollment, EndEnrollment $endEnrollment): RedirectResponse
    {
        $ended = $endEnrollment->handle($enrollment);

        Inertia::flash('toast', [
            'type' => $ended ? 'success' : 'error',
            'message' => __($ended ? 'students.enrollment_ended' : 'students.enrollment_ended_already'),
        ]);

        return back();
    }
}
