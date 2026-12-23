<?php

namespace App\Actions\Messages;

use App\Enums\AttendanceStatus;
use App\Models\ClassSession;

/**
 * Prepares the absence and lateness messages of every recent session that has absent or late students,
 * so the teacher gets all of them in one place without opening each session.
 */
class PrepareRecentAttendanceMessages
{
    public const DAYS = 30;

    public function __construct(private readonly PrepareAttendanceMessages $prepareMessages) {}

    /**
     * @return int How many messages are newly ready to send.
     */
    public function handle(): int
    {
        $sessions = ClassSession::query()
            ->whereDate('date', '>=', today()->subDays(self::DAYS))
            ->whereHas('attendances', fn ($query) => $query->whereIn('status', [AttendanceStatus::ABSENT, AttendanceStatus::LATE]))
            ->get();

        $prepared = 0;

        foreach ($sessions as $session) {
            $prepared += $this->prepareMessages->handle($session);
        }

        return $prepared;
    }
}
