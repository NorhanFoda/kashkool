<?php

namespace App\Actions\Attendance;

use App\Actions\Payments\GenerateSessionCharges;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Marks every student who has no record yet as present. Records that already exist are left as they are.
 */
class MarkAllPresent
{
    public function __construct(
        private readonly MarkSessionHeld $markSessionHeld,
        private readonly GenerateSessionCharges $generateCharges,
    ) {}

    /**
     * Returns how many students were marked, or null when the session does not accept attendance.
     */
    public function handle(ClassSession $session, User $user): ?int
    {
        return DB::transaction(function () use ($session, $user): ?int {
            $current = ClassSession::query()->whereKey($session->getKey())->lockForUpdate()->first();

            if ($current === null || ! $current->acceptsAttendance()) {
                return null;
            }

            $unmarked = Student::query()
                ->onRosterOf($current)
                ->whereDoesntHave('attendances', fn ($attendances) => $attendances->where('class_session_id', $current->id))
                ->pluck('id');

            foreach ($unmarked as $studentId) {
                Attendance::create([
                    'class_session_id' => $current->id,
                    'student_id' => $studentId,
                    'status' => AttendanceStatus::PRESENT,
                    'noted_by' => $user->id,
                ]);
            }

            if ($unmarked->isNotEmpty()) {
                $this->markSessionHeld->handle($current);
                $this->generateCharges->handle($current);
            }

            return $unmarked->count();
        });
    }
}
