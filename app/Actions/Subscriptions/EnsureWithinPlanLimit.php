<?php

namespace App\Actions\Subscriptions;

use App\Enums\PlanLimit;
use App\Models\Organization;
use App\Queries\Subscriptions\PlanUsageQuery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Stops a center from going over its plan: call it first inside the transaction that adds a student or a group.
 * The center's row is locked, so two additions at the same moment cannot both take the last place.
 */
class EnsureWithinPlanLimit
{
    /** The key of the error, shown by the forms and the lists. */
    public const ERROR_KEY = 'plan_limit';

    public function __construct(private readonly PlanUsageQuery $planUsage) {}

    /**
     * @throws ValidationException When the limit is already reached.
     */
    public function handle(PlanLimit $limit): void
    {
        $organizationId = Auth::user()?->organization_id;

        // Console and seeders work for no center in particular, so no plan applies.
        if ($organizationId === null) {
            return;
        }

        Organization::query()->whereKey($organizationId)->lockForUpdate()->first();

        $usage = ($this->planUsage)($organizationId, $limit);

        if ($usage['reached']) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => __('subscriptions.limit_reached.'.$limit->value, [
                    'limit' => $usage['limit'],
                    'plan' => $usage['plan_name'],
                ]),
            ]);
        }
    }
}
