<?php

namespace App\Actions\Students;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Date;

/**
 * The student leaves the group as of today. Nothing is deleted: past attendance and charges keep their history.
 */
class EndEnrollment
{
    /**
     * Returns false when the enrollment had already ended.
     */
    public function handle(Enrollment $enrollment): bool
    {
        return Enrollment::query()
            ->whereKey($enrollment->getKey())
            ->whereNull('ended_at')
            ->update(['ended_at' => Date::today()->toDateString()]) === 1;
    }
}
