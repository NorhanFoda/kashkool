<?php

namespace App\Http\Controllers;

use App\Http\Resources\Subscriptions\CenterAccessResource;
use App\Queries\Subscriptions\CenterAccessQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The one screen a locked center sees. A center that is not locked is sent back to its dashboard.
 */
class SubscriptionLockedController extends Controller
{
    public function __invoke(Request $request, CenterAccessQuery $centerAccess): Response|RedirectResponse
    {
        $organization = $request->user()?->organization;

        abort_if($organization === null, 403);

        $access = $centerAccess($organization);

        if (! $access['locked']) {
            return to_route('dashboard');
        }

        return Inertia::render('subscription/Locked', [
            'access' => (new CenterAccessResource($access))->resolve($request),
        ]);
    }
}
