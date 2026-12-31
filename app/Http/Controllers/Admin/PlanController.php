<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Plans\DeletePlan;
use App\Actions\Plans\SavePlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanRequest;
use App\Http\Resources\Plans\PlanResource;
use App\Models\Plan;
use App\Queries\Plans\ListPlansQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(ListPlansQuery $listPlans): Response
    {
        return Inertia::render('admin/plans/Index', [
            'plans' => PlanResource::collection($listPlans())->resolve(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/plans/Create');
    }

    public function store(PlanRequest $request, SavePlan $savePlan): RedirectResponse
    {
        $savePlan->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('plans.created')]);

        return to_route('admin.plans.index');
    }

    public function edit(Plan $plan): Response
    {
        return Inertia::render('admin/plans/Edit', [
            'plan' => PlanResource::make($plan)->resolve(),
        ]);
    }

    public function update(PlanRequest $request, Plan $plan, SavePlan $savePlan): RedirectResponse
    {
        $savePlan->handle($request->validated(), $plan);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('plans.updated')]);

        return to_route('admin.plans.index');
    }

    public function destroy(Plan $plan, DeletePlan $deletePlan): RedirectResponse
    {
        $blockedBy = $deletePlan->handle($plan);

        if ($blockedBy !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('plans.cannot_delete_'.$blockedBy)]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('plans.deleted')]);

        return to_route('admin.plans.index');
    }
}
