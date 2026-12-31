<?php

namespace App\Queries\Admin;

use App\Enums\UserRole;
use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every center of the platform, newest first, with its owner and its counts. The search matches the center's
 * name or phone and the owner's name, email or phone.
 */
final class ListOrganizationsQuery
{
    /**
     * @return LengthAwarePaginator<int, Organization>
     */
    public function __invoke(string $search = ''): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        // Phones are stored as +20..., so a typed 010... is matched without its leading zero.
        $phoneDigits = ltrim((string) preg_replace('/\D/', '', $search), '0');

        return Organization::query()
            ->with('owner:id,organization_id,name,email,phone')
            ->withCount([
                'groups',
                'students',
                'users as assistants_count' => fn ($users) => $users->where('role', UserRole::ASSISTANT),
            ])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->when($phoneDigits !== '', fn ($query) => $query->orWhere('phone', 'like', '%'.$phoneDigits.'%'))
                    ->orWhereHas('owner', fn ($owner) => $owner->where(
                        fn ($owner) => $owner
                            ->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->when($phoneDigits !== '', fn ($owner) => $owner->orWhere('phone', 'like', '%'.$phoneDigits.'%')),
                    )),
            ))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
