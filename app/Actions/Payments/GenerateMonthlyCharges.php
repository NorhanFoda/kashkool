<?php

namespace App\Actions\Payments;

use App\Enums\FeeType;
use App\Enums\GroupStatus;
use App\Enums\StudentStatus;
use App\Models\Charge;
use App\Models\Enrollment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Creates the monthly fee of every active student in an active monthly group.
 *
 * The fee of a month opens three days before the month ends and is due on the group's due day (1 to 7)
 * of the next month. When the job misses a day, the next run still creates the last opened month, and
 * running it again never doubles a charge (unique enrollment + period). Students with a zero fee
 * (exempt) get no charge.
 */
class GenerateMonthlyCharges
{
    public const OPENS_DAYS_BEFORE_MONTH_END = 3;

    /**
     * @param  int|null  $organizationId  Needed outside a request (scheduler), where no user limits the query.
     * @return int Number of charges created.
     */
    public function handle(?CarbonInterface $today = null, ?int $organizationId = null): int
    {
        $period = $this->latestOpenPeriod(CarbonImmutable::instance($today ?? Carbon::today())->startOfDay());
        $periodEnd = $period->endOfMonth()->startOfDay();
        $dueMonth = $period->addMonth();
        $created = 0;

        Enrollment::query()
            ->with('group:id,fee_amount,due_day')
            ->whereHas('group', fn ($group) => $group->where('fee_type', FeeType::MONTHLY)->where('status', GroupStatus::ACTIVE))
            ->whereHas('student', fn ($student) => $student->where('status', StudentStatus::ACTIVE))
            ->whereDate('started_at', '<=', $periodEnd->toDateString())
            ->where(fn ($ended) => $ended->whereNull('ended_at')->orWhereDate('ended_at', '>=', $period->toDateString()))
            ->when($organizationId, fn ($query, int $id) => $query->where('organization_id', $id))
            ->chunkById(200, function (Collection $enrollments) use ($period, $dueMonth, &$created): void {
                $now = now();
                $rows = [];

                foreach ($enrollments as $enrollment) {
                    $amount = $enrollment->custom_fee ?? $enrollment->group->fee_amount;

                    if ($amount <= 0) {
                        continue;
                    }

                    $rows[] = [
                        'organization_id' => $enrollment->organization_id,
                        'enrollment_id' => $enrollment->id,
                        'kind' => 'monthly',
                        'period' => $period->toDateString(),
                        'class_session_id' => null,
                        'amount' => $amount,
                        'due_date' => $dueMonth->addDays(($enrollment->group->due_day ?? 1) - 1)->toDateString(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    $created += Charge::query()->insertOrIgnore($rows);
                }
            });

        return $created;
    }

    /**
     * First day of the newest month whose fee is already open on the given day.
     */
    private function latestOpenPeriod(CarbonImmutable $today): CarbonImmutable
    {
        $month = $today->startOfMonth();
        $opensOn = $month->endOfMonth()->startOfDay()->subDays(self::OPENS_DAYS_BEFORE_MONTH_END);

        return $today->gte($opensOn) ? $month : $month->subMonth();
    }
}
