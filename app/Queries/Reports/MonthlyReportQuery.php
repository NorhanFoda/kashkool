<?php

namespace App\Queries\Reports;

use App\Models\Student;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * One page of students with their figures for the month (see StudentMonthFiguresQuery). Each student carries
 * the figures in its `figures` attribute.
 */
final class MonthlyReportQuery
{
    public const int PER_PAGE = 20;

    public function __construct(
        private readonly ReportStudentsQuery $students,
        private readonly StudentMonthFiguresQuery $figures,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Student>
     */
    public function __invoke(Carbon $month, ?int $groupId = null): LengthAwarePaginator
    {
        $page = $this->students->builder($month, $groupId)->paginate(self::PER_PAGE)->withQueryString();

        $figures = ($this->figures)($page->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(), $month);

        $page->getCollection()->each(fn (Student $student) => $student->setAttribute('figures', $figures[$student->id]));

        return $page;
    }
}
