<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Subscriptions\UpdateTrialLength;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\TrialLengthRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Lengthens or shortens the running trial of one center.
 */
class OrganizationTrialController extends Controller
{
    public function update(TrialLengthRequest $request, Organization $organization, UpdateTrialLength $updateTrialLength): RedirectResponse
    {
        $updated = $updateTrialLength->handle($organization, $request->days());

        Inertia::flash('toast', [
            'type' => $updated ? 'success' : 'error',
            'message' => __($updated ? 'subscriptions.trial_updated' : 'subscriptions.no_running_trial'),
        ]);

        return to_route('admin.organizations.show', $organization);
    }
}
