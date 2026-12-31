<?php

namespace App\Actions\Plans;

use App\Models\Plan;

/**
 * Deletes a plan. The default plan cannot be deleted (new centers start on it), and neither can a plan that
 * has subscriptions (it can be deactivated instead).
 */
class DeletePlan
{
    /**
     * Returns why the plan was left untouched ("default" or "subscriptions"), or null when it was deleted.
     */
    public function handle(Plan $plan): ?string
    {
        if ($plan->is_default) {
            return 'default';
        }

        if ($plan->subscriptions()->exists()) {
            return 'subscriptions';
        }

        $plan->delete();

        return null;
    }
}
