<?php

namespace App\Queries\Exams;

use App\Models\Exam;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The exams of the center, newest first, optionally of one group, with how many grades each has.
 */
final class ListExamsQuery
{
    /**
     * @return LengthAwarePaginator<int, Exam>
     */
    public function __invoke(?int $groupId = null): LengthAwarePaginator
    {
        return Exam::query()
            ->with('group:id,name')
            ->withCount('grades')
            ->when($groupId, fn ($query, int $id) => $query->where('group_id', $id))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
