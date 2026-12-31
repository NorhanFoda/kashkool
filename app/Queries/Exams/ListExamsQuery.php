<?php

namespace App\Queries\Exams;

use App\Models\Exam;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The exams of the center, newest first, narrowed by the filters the Exam model declares, with how many grades each has.
 */
final class ListExamsQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Exam::$filters
     * @return LengthAwarePaginator<int, Exam>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Exam::query()
            ->with('group:id,name')
            ->withCount('grades')
            ->filter($filters)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
