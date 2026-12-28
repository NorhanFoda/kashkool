<?php

namespace App\Actions\Messages;

use App\Enums\MessageType;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Queries\Reports\StudentMonthFiguresQuery;
use Carbon\CarbonInterface;

/**
 * Writes the monthly report message of one student from the organization's template (its own or the built-in one).
 * It carries only that student's own figures, never a ranking or a comparison with other students.
 *
 * @phpstan-import-type Figures from StudentMonthFiguresQuery
 */
class BuildMonthlyReportBody
{
    /**
     * @param  Figures  $figures
     */
    public function handle(Student $student, CarbonInterface $month, array $figures, Organization $organization): string
    {
        $grades = $figures['grades'] === []
            ? 'مفيش امتحانات الشهر ده.'
            : implode("\n", array_map(
                fn (array $grade): string => '- '.$grade['title'].': '.$grade['score'].' من '.$grade['max'],
                $figures['grades'],
            ));

        return Message::renderTemplate($organization->messageTemplate(MessageType::MONTHLY_REPORT), [
            'student' => $student->name,
            'month' => $month->copy()->settings(['locale' => 'ar'])->translatedFormat('F Y'),
            'present' => (string) $figures['present'],
            'late' => (string) $figures['late'],
            'absent' => (string) $figures['absent'],
            'paid' => $this->pounds($figures['paid']),
            'balance' => $this->pounds($figures['balance']),
            'grades' => $grades,
            'center' => $organization->name,
        ]);
    }

    /**
     * Piasters as pounds: 15000 becomes 150 and 15050 becomes 150.50.
     */
    private function pounds(int $piasters): string
    {
        $pounds = $piasters / 100;

        return fmod($pounds, 1.0) === 0.0 ? (string) (int) $pounds : number_format($pounds, 2, '.', '');
    }
}
