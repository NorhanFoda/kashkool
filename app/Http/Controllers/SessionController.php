<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sessions\SessionsDayRequest;
use App\Http\Resources\Attendance\RosterStudentResource;
use App\Http\Resources\Sessions\DaySessionResource;
use App\Http\Resources\Sessions\SessionResource;
use App\Models\ClassSession;
use App\Queries\Attendance\SessionRosterQuery;
use App\Queries\Sessions\ListSessionsByDayQuery;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function index(SessionsDayRequest $request, ListSessionsByDayQuery $listSessions): Response
    {
        $day = $request->day();

        return Inertia::render('sessions/Index', [
            'sessions' => DaySessionResource::collection($listSessions($day->toDateString()))->resolve(),
            'date' => $day->toDateString(),
            'previousDate' => $day->copy()->subDay()->toDateString(),
            'nextDate' => $day->copy()->addDay()->toDateString(),
            'isToday' => $day->isToday(),
        ]);
    }

    public function show(ClassSession $classSession, SessionRosterQuery $roster): Response
    {
        $classSession->load('group');

        return Inertia::render('sessions/Show', [
            'session' => (new SessionResource($classSession))->resolve(),
            'students' => RosterStudentResource::collection($roster($classSession))->resolve(),
        ]);
    }
}
