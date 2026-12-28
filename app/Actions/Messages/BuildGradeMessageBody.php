<?php

namespace App\Actions\Messages;

use App\Enums\MessageType;
use App\Models\Exam;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;

/**
 * Writes the grade message of one student from the organization's template (its own or the built-in one).
 * It carries only that student's grade, never a ranking or a comparison.
 */
class BuildGradeMessageBody
{
    public function handle(Exam $exam, Student $student, string|float $score, Organization $organization): string
    {
        $exam->loadMissing('group');

        return Message::renderTemplate($organization->messageTemplate(MessageType::GRADE), [
            'student' => $student->name,
            'group' => $exam->group->name,
            'exam' => $exam->title,
            'date' => $exam->date->format('d/m/Y'),
            'score' => $this->number((float) $score),
            'max' => (string) $exam->max_score,
            'center' => $organization->name,
        ]);
    }

    /**
     * 18.00 becomes 18 and 17.50 becomes 17.5.
     */
    private function number(float $value): string
    {
        return fmod($value, 1.0) === 0.0
            ? (string) (int) $value
            : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
