<?php

namespace App\Queries\Reports;

use App\Enums\AttendanceStatus;
use App\Enums\MessageType;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Grade;
use App\Models\Message;
use App\Models\Payment;
use Carbon\CarbonInterface;

/**
 * The figures of a monthly report for a set of students, computed with a handful of grouped queries (not one
 * set per student): attendance counts, money paid in the month, what is still owed on charges due by the end
 * of the month, the grades of exams held in the month, and how many report messages exist for the month.
 *
 * Money is in piasters. Grades carry the score and the maximum only: no ranking, no comparison.
 *
 * @phpstan-type Figures array{present: int, late: int, absent: int, paid: int, balance: int, grades: list<array{title: string, date: string, score: string, max: int}>, messages: int}
 */
final class StudentMonthFiguresQuery
{
    /**
     * @param  array<int, int>  $studentIds
     * @return array<int, Figures> Keyed by student id; every given student has an entry.
     */
    public function __invoke(array $studentIds, CarbonInterface $month): array
    {
        if ($studentIds === []) {
            return [];
        }

        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        $figures = [];

        foreach ($studentIds as $id) {
            $figures[$id] = ['present' => 0, 'late' => 0, 'absent' => 0, 'paid' => 0, 'balance' => 0, 'grades' => [], 'messages' => 0];
        }

        $attendance = Attendance::query()
            ->selectRaw('attendances.student_id as student_id, attendances.status as status, count(*) as total')
            ->whereIn('attendances.student_id', $studentIds)
            ->whereHas('classSession', fn ($session) => $session->whereDate('date', '>=', $start)->whereDate('date', '<=', $end))
            ->groupBy('attendances.student_id', 'attendances.status')
            ->get();

        foreach ($attendance as $row) {
            $key = match ($row->status) {
                AttendanceStatus::PRESENT => 'present',
                AttendanceStatus::LATE => 'late',
                AttendanceStatus::ABSENT => 'absent',
            };

            $figures[(int) $row->student_id][$key] = (int) $row->getAttribute('total');
        }

        $payments = Payment::query()
            ->join('charges', 'charges.id', '=', 'payments.charge_id')
            ->join('enrollments', 'enrollments.id', '=', 'charges.enrollment_id')
            ->selectRaw('enrollments.student_id as student_id, sum(payments.amount) as total')
            ->whereIn('enrollments.student_id', $studentIds)
            ->whereDate('payments.paid_at', '>=', $start)
            ->whereDate('payments.paid_at', '<=', $end)
            ->groupBy('enrollments.student_id')
            ->get();

        foreach ($payments as $row) {
            $figures[(int) $row->getAttribute('student_id')]['paid'] = (int) $row->getAttribute('total');
        }

        $owed = Charge::query()
            ->unsettled()
            ->join('enrollments', 'enrollments.id', '=', 'charges.enrollment_id')
            ->selectRaw('enrollments.student_id as student_id, sum(charges.amount - '.Charge::SETTLED_SQL.') as total')
            ->whereIn('enrollments.student_id', $studentIds)
            ->whereDate('charges.due_date', '<=', $end)
            ->groupBy('enrollments.student_id')
            ->get();

        foreach ($owed as $row) {
            $figures[(int) $row->getAttribute('student_id')]['balance'] = (int) $row->getAttribute('total');
        }

        $grades = Grade::query()
            ->with('exam:id,title,date,max_score')
            ->whereIn('student_id', $studentIds)
            ->whereHas('exam', fn ($exam) => $exam->whereDate('date', '>=', $start)->whereDate('date', '<=', $end))
            ->get()
            ->sortBy([fn (Grade $a, Grade $b): int => $a->exam->date <=> $b->exam->date, fn (Grade $a, Grade $b): int => $a->exam->title <=> $b->exam->title]);

        foreach ($grades as $grade) {
            $figures[$grade->student_id]['grades'][] = [
                'title' => $grade->exam->title,
                'date' => $grade->exam->date->toDateString(),
                'score' => $this->number((float) $grade->score),
                'max' => $grade->exam->max_score,
            ];
        }

        $messages = Message::query()
            ->selectRaw('student_id, count(*) as total')
            ->whereIn('student_id', $studentIds)
            ->where('type', MessageType::MONTHLY_REPORT)
            ->whereDate('period', $start)
            ->groupBy('student_id')
            ->get();

        foreach ($messages as $row) {
            $figures[(int) $row->student_id]['messages'] = (int) $row->getAttribute('total');
        }

        /** @var array<int, Figures> $result */
        $result = $figures;

        return $result;
    }

    /**
     * 18.00 becomes 18 and 17.50 becomes 17.5.
     */
    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
