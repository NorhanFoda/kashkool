<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\Payments\ListOverdueRequest;
use App\Http\Resources\Groups\GroupOptionResource;
use App\Http\Resources\Payments\OverdueChargeResource;
use App\Queries\Groups\GroupOptionsQuery;
use App\Queries\Payments\OverdueChargesQuery;
use App\Queries\Payments\OverdueSummaryQuery;
use Inertia\Inertia;
use Inertia\Response;

class OverdueController extends Controller
{
    public function index(ListOverdueRequest $request, OverdueChargesQuery $charges, OverdueSummaryQuery $summary, GroupOptionsQuery $groups): Response
    {
        $overall = $summary();

        return Inertia::render('overdue/Index', [
            'charges' => OverdueChargeResource::collection($charges($request->groupId(), $request->age(), $request->sort()))->response()->getData(true),
            'summary' => ['total' => $overall['total'] / 100, 'count' => $overall['count']],
            'methods' => PaymentMethod::options(),
            'groups' => GroupOptionResource::collection($groups())->resolve(),
            'filters' => [
                'group_id' => $request->groupId(),
                'age' => $request->age()->value,
                'sort' => $request->sort()->value,
            ],
        ]);
    }
}
