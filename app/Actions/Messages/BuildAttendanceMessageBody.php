<?php

namespace App\Actions\Messages;

use App\Enums\MessageType;
use App\Enums\Weekday;
use App\Models\ClassSession;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;

/**
 * Writes the text of an absence or lateness message from the organization's template (its own or the built-in one).
 */
class BuildAttendanceMessageBody
{
    public function handle(MessageType $type, ClassSession $session, Student $student, Organization $organization): string
    {
        $session->loadMissing('group');

        return Message::renderTemplate($organization->messageTemplate($type), [
            'student' => $student->name,
            'group' => $session->group->name,
            'day' => Weekday::from($session->date->dayOfWeek)->label(),
            'date' => $session->date->format('d/m/Y'),
            'center' => $organization->name,
        ]);
    }
}
