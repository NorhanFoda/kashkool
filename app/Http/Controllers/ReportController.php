<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\ReportMonthRequest;
use App\Http\Resources\Groups\GroupOptionResource;
use App\Http\Resources\Reports\StudentReportResource;
use App\Queries\Groups\GroupOptionsQuery;
use App\Queries\Reports\MonthlyReportQuery;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * The monthly report of every student for one month, generated from the data on each visit.
     */
    public function index(ReportMonthRequest $request, MonthlyReportQuery $report, GroupOptionsQuery $groups): Response
    {
        $month = $request->month();

        return Inertia::render('reports/Index', [
            'students' => StudentReportResource::collection($report($month, $request->groupId()))->response()->getData(true),
            'groups' => GroupOptionResource::collection($groups())->resolve(),
            'filters' => [
                'month' => $month->format('Y-m'),
                'group_id' => $request->groupId(),
            ],
            'monthLabel' => $month->copy()->settings(['locale' => 'ar'])->translatedFormat('F Y'),
        ]);
    }
}
