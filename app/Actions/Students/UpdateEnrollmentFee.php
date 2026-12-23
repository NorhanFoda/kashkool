<?php

namespace App\Actions\Students;

use App\Models\Enrollment;

/**
 * Changes the special price of a current enrollment. Empty means the group fee, 0 an exemption.
 */
class UpdateEnrollmentFee
{
    /**
     * Returns false when the enrollment has already ended.
     */
    public function handle(Enrollment $enrollment, int|float|string|null $customFee): bool
    {
        return Enrollment::query()
            ->whereKey($enrollment->getKey())
            ->whereNull('ended_at')
            ->update(['custom_fee' => Enrollment::feeToPiasters($customFee)]) === 1;
    }
}
