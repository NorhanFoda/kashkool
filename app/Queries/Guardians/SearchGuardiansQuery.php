<?php

namespace App\Queries\Guardians;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Collection;

/**
 * Quick lookup of existing guardians by name or phone for the student form.
 */
final class SearchGuardiansQuery
{
    private const MIN_LENGTH = 2;

    private const LIMIT = 8;

    /**
     * @return Collection<int, Guardian>
     */
    public function __invoke(string $term): Collection
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return new Collection;
        }

        return Guardian::query()
            ->filter(['search' => $term])
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }
}
