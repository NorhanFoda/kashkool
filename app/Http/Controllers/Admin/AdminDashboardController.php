<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\Admin\PlatformCountsQuery;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __invoke(PlatformCountsQuery $counts): Response
    {
        return Inertia::render('admin/Index', ['counts' => $counts()]);
    }
}
