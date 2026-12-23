<?php

namespace App\Actions\Guardians;

use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;

/**
 * Deletes a guardian and unlinks them from their students. A guardian who is the only one of a student
 * cannot be deleted, because every student needs at least one guardian.
 */
class DeleteGuardian
{
    /**
     * Returns the students that would be left without a guardian. When it is empty, the guardian was deleted.
     *
     * @return Collection<int, Student>
     */
    public function handle(Guardian $guardian): Collection
    {
        $orphans = $guardian->students()->has('guardians', '=', 1)->get();

        if ($orphans->isEmpty()) {
            $guardian->delete();
        }

        return $orphans;
    }
}
