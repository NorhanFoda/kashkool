<?php

namespace App\Actions\Payments;

use App\Enums\AttendanceStatus;
use App\Enums\FeeType;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Enrollment;

/**
 * Keeps the per-session charges of one session in line with its attendance: every student who was present
 * or late owes the session fee. A student whose attendance changed to absent loses the charge, unless
 * money was already paid against it. Groups with a monthly fee are not touched.
 */
class GenerateSessionCharges
{
    /**
     * @return int Number of charges created.
     */
    public function handle(ClassSession $session): int
    {
        $session->loadMissing('group');
        $group = $session->group;

        if ($group->fee_type !== FeeType::PER_SESSION) {
            return 0;
        }

        $date = $session->date->toDateString();

        $attended = Attendance::query()
            ->where('class_session_id', $session->id)
            ->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE])
            ->pluck('student_id');

        $enrollments = Enrollment::query()
            ->where('group_id', $group->id)
            ->whereIn('student_id', $attended)
            ->whereDate('started_at', '<=', $date)
            ->where(fn ($ended) => $ended->whereNull('ended_at')->orWhereDate('ended_at', '>=', $date))
            ->get();

        Charge::query()
            ->where('class_session_id', $session->id)
            ->whereNotIn('enrollment_id', $enrollments->modelKeys())
            ->whereDoesntHave('payments')
            ->delete();

        $now = now();
        $rows = [];

        foreach ($enrollments as $enrollment) {
            $amount = $enrollment->custom_fee ?? $group->fee_amount;

            if ($amount <= 0) {
                continue;
            }

            $rows[] = [
                'organization_id' => $session->organization_id,
                'enrollment_id' => $enrollment->id,
                'kind' => 'session',
                'period' => null,
                'class_session_id' => $session->id,
                'amount' => $amount,
                'due_date' => $date,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows === [] ? 0 : Charge::query()->insertOrIgnore($rows);
    }
}
