<?php

namespace App\Queries\Guardians;

use App\Models\Guardian;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The guardians list with the number of students each one is linked to; searchable by name or phone.
 */
final class ListGuardiansQuery
{
    /**
     * @return LengthAwarePaginator<int, Guardian>
     */
    public function __invoke(string $search = ''): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        // Phones are stored as +20..., so a typed 010... is matched without its leading zero.
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        return Guardian::query()
            ->with('students:id,name')
            ->withCount('students')
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->when($phoneDigits !== '', fn ($query) => $query->orWhere('phone', 'like', '%'.$phoneDigits.'%')),
            ))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }
}
