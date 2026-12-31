<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Subscriptions\AssignSubscription;
use App\Actions\Subscriptions\CancelSubscription;
use App\Actions\Subscriptions\RenewSubscription;
use App\Actions\Subscriptions\RestoreSubscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\AssignSubscriptionRequest;
use App\Http\Requests\Subscriptions\ListSubscriptionsRequest;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\Organization;
use App\Models\Subscription;
use App\Queries\Subscriptions\ListSubscriptionsQuery;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The super admin records the subscriptions by hand: assign a plan, renew the next month, cancel a period (or bring a cancelled one back).
 */
class SubscriptionController extends Controller
{
    public function index(ListSubscriptionsRequest $request, ListSubscriptionsQuery $listSubscriptions): Response
    {
        return Inertia::render('admin/subscriptions/Index', [
            'subscriptions' => SubscriptionResource::collection($listSubscriptions([
                'search' => $request->search(),
                'status' => $request->status(),
            ]))->response()->getData(true),
            'filters' => ['q' => $request->search(), 'status' => $request->status()],
        ]);
    }

    public function store(AssignSubscriptionRequest $request, Organization $organization, AssignSubscription $assignSubscription): RedirectResponse
    {
        $subscription = $assignSubscription->handle($organization, $request->planId(), $request->startsOn());

        $this->toast($subscription !== null, 'subscriptions.assigned', 'subscriptions.already_active');

        return to_route('admin.organizations.show', $organization);
    }

    public function renew(Subscription $subscription, RenewSubscription $renewSubscription): RedirectResponse
    {
        $this->toast($renewSubscription->handle($subscription) !== null, 'subscriptions.renewed', 'subscriptions.cannot_renew');

        return to_route('admin.organizations.show', $subscription->organization_id);
    }

    public function cancel(Subscription $subscription, CancelSubscription $cancelSubscription): RedirectResponse
    {
        $this->toast($cancelSubscription->handle($subscription), 'subscriptions.cancelled', 'subscriptions.already_cancelled');

        return to_route('admin.organizations.show', $subscription->organization_id);
    }

    public function restore(Subscription $subscription, RestoreSubscription $restoreSubscription): RedirectResponse
    {
        $this->toast($restoreSubscription->handle($subscription), 'subscriptions.restored', 'subscriptions.cannot_restore');

        return to_route('admin.organizations.show', $subscription->organization_id);
    }

    private function toast(bool $succeeded, string $success, string $failure): void
    {
        Inertia::flash('toast', ['type' => $succeeded ? 'success' : 'error', 'message' => __($succeeded ? $success : $failure)]);
    }
}
