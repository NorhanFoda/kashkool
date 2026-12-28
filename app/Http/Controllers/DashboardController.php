<?php

namespace App\Http\Controllers;

use App\Http\Resources\Dashboard\FrequentAbsenteeResource;
use App\Http\Resources\Sessions\DaySessionResource;
use App\Queries\Dashboard\ActiveStudentsCountQuery;
use App\Queries\Dashboard\CollectedThisMonthQuery;
use App\Queries\Dashboard\FrequentAbsenteesQuery;
use App\Queries\Payments\OverdueSummaryQuery;
use App\Queries\Sessions\ListSessionsByDayQuery;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        CollectedThisMonthQuery $collected,
        OverdueSummaryQuery $overdue,
        ActiveStudentsCountQuery $students,
        ListSessionsByDayQuery $todaySessions,
        FrequentAbsenteesQuery $absentees,
    ): Response {
        $overall = $overdue();

        return Inertia::render('Dashboard', [
            'collected' => $collected() / 100,
            'overdue' => ['total' => $overall['total'] / 100, 'count' => $overall['count']],
            'studentsCount' => $students(),
            'sessions' => DaySessionResource::collection($todaySessions(today()->toDateString()))->resolve(),
            'absentees' => FrequentAbsenteeResource::collection($absentees())->resolve(),
            'absenteeRule' => ['days' => FrequentAbsenteesQuery::WINDOW_DAYS, 'min' => FrequentAbsenteesQuery::MIN_ABSENCES],
        ]);
    }
}
