<?php

namespace App\Queries\Students;

use App\Enums\StudentStatus;
use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The students list: filtered by status, searchable by student name or by guardian name and phone.
 */
final class ListStudentsQuery
{
    /**
     * @return LengthAwarePaginator<int, Student>
     */
    public function __invoke(string $search = '', ?StudentStatus $status = StudentStatus::ACTIVE): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        // Phones are stored as +20..., so a typed 010... is matched without its leading zero.
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        return Student::query()
            ->with(['guardians', 'activeGroups'])
            ->when($status, fn ($query, StudentStatus $status) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhereHas('guardians', fn ($guardians) => $guardians
                        ->where('name', 'like', $like)
                        ->when($phoneDigits !== '', fn ($guardians) => $guardians->orWhere('phone', 'like', '%'.$phoneDigits.'%'))),
            ))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }
}
