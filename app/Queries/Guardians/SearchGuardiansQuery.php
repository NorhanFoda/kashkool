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

        $like = '%'.addcslashes($term, '%_\\').'%';
        // Phones are stored as +20..., so a typed 010... is matched without its leading zero.
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $term), '0');

        return Guardian::query()
            ->where(fn ($query) => $query
                ->where('name', 'like', $like)
                ->when($phoneDigits !== '', fn ($query) => $query->orWhere('phone', 'like', '%'.$phoneDigits.'%')))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }
}
