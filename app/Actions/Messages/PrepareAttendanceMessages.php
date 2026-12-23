<?php

namespace App\Actions\Messages;

use App\Enums\AttendanceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * Brings the absence and lateness messages of a session in line with its attendance: one message per
 * guardian of every absent or late student, for the types the organization has switched on.
 *
 * Safe to run again after attendance changes: existing messages are kept, new ones are added, and a message
 * that was never opened and no longer matches the attendance is removed. A guardian who opted out gets a
 * skipped row (so the teacher sees why) and never a message to send.
 */
class PrepareAttendanceMessages
{
    public function __construct(private readonly BuildAttendanceMessageBody $buildBody) {}

    /**
     * @return int How many messages are newly ready to send.
     */
    public function handle(ClassSession $session): int
    {
        return DB::transaction(function () use ($session): int {
            $organization = Organization::query()->whereKey($session->organization_id)->firstOrFail();
            $session->loadMissing('group');

            $attendances = Attendance::query()
                ->where('class_session_id', $session->id)
                ->whereIn('status', [AttendanceStatus::ABSENT, AttendanceStatus::LATE])
                ->with('student.guardians')
                ->get();

            $keep = [];
            $prepared = 0;

            foreach ($attendances as $attendance) {
                $type = $attendance->status === AttendanceStatus::ABSENT ? MessageType::ABSENCE : MessageType::LATENESS;

                if (! $organization->notificationEnabled($type)) {
                    continue;
                }

                foreach ($attendance->student->guardians as $guardian) {
                    $body = $this->buildBody->handle($type, $session, $attendance->student, $organization);

                    $message = Message::query()->firstOrCreate(
                        [
                            'class_session_id' => $session->id,
                            'student_id' => $attendance->student_id,
                            'guardian_id' => $guardian->id,
                            'type' => $type,
                        ],
                        [
                            'body' => $body,
                            'status' => $guardian->hasOptedOut() ? MessageStatus::SKIPPED : MessageStatus::PREPARED,
                        ],
                    );

                    // A message nobody has opened yet follows the current text; one that was opened, sent or
                    // rewritten by hand is left alone.
                    if (! $message->wasRecentlyCreated && ! $message->body_edited && $message->status === MessageStatus::PREPARED && $message->body !== $body) {
                        $message->update(['body' => $body]);
                    }

                    $keep[] = $message->id;

                    if ($message->wasRecentlyCreated && $message->status === MessageStatus::PREPARED) {
                        $prepared++;
                    }
                }
            }

            Message::query()
                ->where('class_session_id', $session->id)
                ->whereIn('type', [MessageType::ABSENCE, MessageType::LATENESS])
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
                ->whereNotIn('id', $keep)
                ->delete();

            return $prepared;
        });
    }
}
