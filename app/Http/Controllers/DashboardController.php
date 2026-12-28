<?php

namespace App\Http\Controllers;

use App\Http\Resources\Dashboard\FrequentAbsenteeResource;
use App\Http\Resources\Sessions\DaySessionResource;
use App\Queries\Dashboard\ActiveStudentsCountQuery;
use App\Queries\Dashboard\CollectedThisMonthQuery;
use App\Queries\Dashboard\FrequentAbsenteesQuery;
use App\Queries\Payments\OverdueSummaryQuery;
use App\Queries\Sessions\ListSessionsByDayQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        CollectedThisMonthQuery $collected,
        OverdueSummaryQuery $overdue,
        ActiveStudentsCountQuery $students,
        ListSessionsByDayQuery $todaySessions,
        FrequentAbsenteesQuery $absentees,
    ): Response {
        // Money figures belong to the owner: an assistant gets none of them (and the queries do not run).
        $canSeeMoney = $request->user()->isOwner();
        $overall = $canSeeMoney ? $overdue() : null;

        return Inertia::render('Dashboard', [
            'canSeeMoney' => $canSeeMoney,
            'collected' => $canSeeMoney ? $collected() / 100 : null,
            'overdue' => $overall === null ? null : ['total' => $overall['total'] / 100, 'count' => $overall['count']],
            'studentsCount' => $students(),
            'sessions' => DaySessionResource::collection($todaySessions(today()->toDateString()))->resolve(),
            'absentees' => FrequentAbsenteeResource::collection($absentees())->resolve(),
            'absenteeRule' => ['days' => FrequentAbsenteesQuery::WINDOW_DAYS, 'min' => FrequentAbsenteesQuery::MIN_ABSENCES],
        ]);
    }
}
