<?php

namespace App\Queries\Guardians;

use App\Models\Guardian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The guardians list with the number of students each one is linked to. The filters are the ones the
 * Guardian model declares.
 */
final class ListGuardiansQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Guardian::$filters
     * @return LengthAwarePaginator<int, Guardian>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Guardian::query()
            ->with('students:id,name')
            ->withCount('students')
            ->filter($filters)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }
}
