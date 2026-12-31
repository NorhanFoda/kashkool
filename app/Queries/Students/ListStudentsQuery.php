<?php

namespace App\Queries\Students;

use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The students list. The filters are the ones the Student model declares; active students show by default.
 */
final class ListStudentsQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Student::$filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Student::query()
            ->with(['guardians', 'activeGroups'])
            ->filter($filters + ['status' => StudentStatus::ACTIVE])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }
}
