<?php

namespace App\Http\Controllers;

use App\Actions\Payments\GenerateMonthlyCharges;
use App\Enums\PaymentMethod;
use App\Http\Requests\Payments\ListChargesRequest;
use App\Http\Resources\Payments\ChargeResource;
use App\Queries\Payments\ChargesQuery;
use Inertia\Inertia;
use Inertia\Response;

class ChargeController extends Controller
{
    public function index(ListChargesRequest $request, ChargesQuery $charges, GenerateMonthlyCharges $generateCharges): Response
    {
        // Safety net next to the daily job, so the monthly fees are there the moment the page opens.
        $generateCharges->handle();

        return Inertia::render('charges/Index', [
            'charges' => ChargeResource::collection($charges($request->filter()))->response()->getData(true),
            'filter' => $request->filter()->value,
            'methods' => PaymentMethod::options(),
        ]);
    }
}
