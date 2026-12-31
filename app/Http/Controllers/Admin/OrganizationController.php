<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListOrganizationsRequest;
use App\Http\Resources\Admin\OrganizationGroupResource;
use App\Http\Resources\Admin\OrganizationResource;
use App\Http\Resources\Admin\OrganizationStudentResource;
use App\Http\Resources\Plans\PlanOptionResource;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\Organization;
use App\Queries\Admin\ListOrganizationsQuery;
use App\Queries\Admin\OrganizationGroupsQuery;
use App\Queries\Admin\OrganizationOverviewQuery;
use App\Queries\Admin\OrganizationStudentsQuery;
use App\Queries\Plans\ActivePlansQuery;
use App\Queries\Subscriptions\OrganizationSubscriptionsQuery;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The super admin's read-only view of the centers: nothing here changes a center's data.
 */
class OrganizationController extends Controller
{
    public function index(ListOrganizationsRequest $request, ListOrganizationsQuery $listOrganizations): Response
    {
        return Inertia::render('admin/organizations/Index', [
            'organizations' => OrganizationResource::collection($listOrganizations(['search' => $request->search(), 'subscription' => $request->subscription()]))
                ->response()
                ->getData(true),
            'filters' => ['q' => $request->search(), 'subscription' => $request->subscription()],
        ]);
    }

    public function show(
        Organization $organization,
        OrganizationOverviewQuery $overview,
        OrganizationGroupsQuery $groups,
        OrganizationStudentsQuery $students,
        OrganizationSubscriptionsQuery $subscriptions,
        ActivePlansQuery $plans,
    ): Response {
        return Inertia::render('admin/organizations/Show', [
            'organization' => OrganizationResource::make($overview($organization))->resolve(),
            'groups' => OrganizationGroupResource::collection($groups($organization))->resolve(),
            'subscriptions' => SubscriptionResource::collection($subscriptions($organization))->resolve(),
            'plans' => PlanOptionResource::collection($plans())->resolve(),
            'students' => OrganizationStudentResource::collection($students($organization))
                ->response()
                ->getData(true),
        ]);
    }
}
