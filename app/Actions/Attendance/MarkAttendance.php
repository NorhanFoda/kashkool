<?php

namespace App\Actions\Attendance;

use App\Actions\Messages\PrepareAttendanceMessages;
use App\Actions\Payments\GenerateSessionCharges;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Records one student's attendance for a session: one row per session and student, changed in place on
 * every later tap. The first record makes the session held, and the absence and lateness messages are kept
 * in line with it. Per-session fees follow it too.
 */
class MarkAttendance
{
    public function __construct(
        private readonly MarkSessionHeld $markSessionHeld,
        private readonly PrepareAttendanceMessages $prepareMessages,
        private readonly GenerateSessionCharges $generateCharges,
    ) {}

    /**
     * Returns false when nothing was saved: the session does not accept attendance (cancelled, moved,
     * or still in the future) or the student is not on its list.
     */
    public function handle(ClassSession $session, Student $student, AttendanceStatus $status, User $user): bool
    {
        return DB::transaction(function () use ($session, $student, $status, $user): bool {
            // The row is locked and re-read, so a cancellation that runs at the same time cannot slip in.
            $current = ClassSession::query()->whereKey($session->getKey())->lockForUpdate()->first();

            if ($current === null || ! $current->acceptsAttendance()) {
                return false;
            }

            if (! Student::query()->onRosterOf($current)->whereKey($student->getKey())->exists()) {
                return false;
            }

            Attendance::query()->updateOrCreate(
                ['class_session_id' => $current->id, 'student_id' => $student->id],
                ['status' => $status, 'noted_by' => $user->id],
            );

            $this->markSessionHeld->handle($current);

            // The absence and lateness messages follow the attendance, so they are ready without a separate step.
            $this->prepareMessages->handle($current);

            // A per-session group charges every student who attended.
            $this->generateCharges->handle($current);

            return true;
        });
    }
}
