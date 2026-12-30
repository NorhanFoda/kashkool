<?php

namespace App\Actions\Plans;

use App\Models\Plan;

/**
 * Deletes a plan. The default plan cannot be deleted: new centers start on it.
 * (A plan that already has subscriptions will only be deactivated, not deleted, once subscriptions exist.)
 */
class DeletePlan
{
    /**
     * Returns false when the plan is the default one and was left untouched.
     */
    public function handle(Plan $plan): bool
    {
        if ($plan->is_default) {
            return false;
        }

        $plan->delete();

        return true;
    }
}
