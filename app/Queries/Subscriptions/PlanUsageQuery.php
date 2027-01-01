<?php

namespace App\Queries\Subscriptions;

use App\Enums\GroupStatus;
use App\Enums\PlanLimit;
use App\Enums\StudentStatus;
use App\Models\Group;
use App\Models\Student;
use App\Models\Subscription;

/**
 * How much of one plan limit a center uses, by the plan of the period that covers today. An empty limit is
 * unlimited. Counted live, so a change of plan or of the plan's limits takes effect at once.
 */
final class PlanUsageQuery
{
    /**
     * @return array{plan_name: string|null, used: int, limit: int|null, reached: bool}
     */
    public function __invoke(int $organizationId, PlanLimit $limit): array
    {
        $plan = Subscription::query()
            ->where('organization_id', $organizationId)
            ->covering()
            ->with('plan:id,name,student_limit,group_limit')
            ->orderByDesc('ends_at')
            ->first()
            ?->plan;

        $max = match ($limit) {
            PlanLimit::STUDENTS => $plan?->student_limit,
            PlanLimit::GROUPS => $plan?->group_limit,
        };

        $used = match ($limit) {
            PlanLimit::STUDENTS => $this->activeStudents($organizationId),
            PlanLimit::GROUPS => $this->activeGroups($organizationId),
        };

        return [
            'plan_name' => $plan?->name,
            'used' => $used,
            'limit' => $max,
            'reached' => $max !== null && $used >= $max,
        ];
    }

    private function activeStudents(int $organizationId): int
    {
        return Student::query()
            ->where('organization_id', $organizationId)
            ->where('status', StudentStatus::ACTIVE)
            ->count();
    }

    private function activeGroups(int $organizationId): int
    {
        return Group::query()
            ->where('organization_id', $organizationId)
            ->where('status', GroupStatus::ACTIVE)
            ->count();
    }
}
