<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Discounts\SaveDiscount;
use App\Actions\Discounts\ToggleDiscount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Discounts\DiscountRequest;
use App\Http\Resources\Discounts\DiscountResource;
use App\Http\Resources\Plans\PlanOptionResource;
use App\Models\PlanDiscount;
use App\Queries\Discounts\ListDiscountsQuery;
use App\Queries\Plans\ActivePlansQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The super admin runs discounts on the plans. A discount is stopped, not deleted: subscriptions point to it.
 */
class PlanDiscountController extends Controller
{
    public function index(ListDiscountsQuery $listDiscounts): Response
    {
        return Inertia::render('admin/discounts/Index', [
            'discounts' => DiscountResource::collection($listDiscounts())->resolve(),
        ]);
    }

    public function create(ActivePlansQuery $plans): Response
    {
        return Inertia::render('admin/discounts/Create', [
            'plans' => PlanOptionResource::collection($plans())->resolve(),
        ]);
    }

    public function store(DiscountRequest $request, SaveDiscount $saveDiscount): RedirectResponse
    {
        $saveDiscount->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('discounts.created')]);

        return to_route('admin.discounts.index');
    }

    public function edit(PlanDiscount $discount): Response
    {
        return Inertia::render('admin/discounts/Edit', [
            'discount' => DiscountResource::make($discount)->resolve(),
        ]);
    }

    public function update(DiscountRequest $request, PlanDiscount $discount, SaveDiscount $saveDiscount): RedirectResponse
    {
        $saveDiscount->handle($request->validated(), $discount);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('discounts.updated')]);

        return to_route('admin.discounts.index');
    }

    public function toggleStatus(PlanDiscount $discount, ToggleDiscount $toggleDiscount): RedirectResponse
    {
        $blockedBy = $toggleDiscount->handle($discount);

        Inertia::flash('toast', match (true) {
            $blockedBy !== null => ['type' => 'error', 'message' => __('discounts.cannot_activate_'.$blockedBy)],
            $discount->is_active => ['type' => 'success', 'message' => __('discounts.activated')],
            default => ['type' => 'success', 'message' => __('discounts.stopped')],
        });

        return to_route('admin.discounts.index');
    }
}
