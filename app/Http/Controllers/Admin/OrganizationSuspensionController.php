<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Subscriptions\ResumeOrganization;
use App\Actions\Subscriptions\SuspendOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\SuspendOrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The super admin stops or restores the account of one center by hand.
 */
class OrganizationSuspensionController extends Controller
{
    public function store(SuspendOrganizationRequest $request, Organization $organization, SuspendOrganization $suspendOrganization): RedirectResponse
    {
        $suspendOrganization->handle($organization, $request->reason(), $request->contact());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('subscriptions.suspended')]);

        return to_route('admin.organizations.show', $organization);
    }

    public function destroy(Organization $organization, ResumeOrganization $resumeOrganization): RedirectResponse
    {
        $resumed = $resumeOrganization->handle($organization);

        Inertia::flash('toast', [
            'type' => $resumed ? 'success' : 'error',
            'message' => __($resumed ? 'subscriptions.resumed' : 'subscriptions.not_suspended'),
        ]);

        return to_route('admin.organizations.show', $organization);
    }
}
