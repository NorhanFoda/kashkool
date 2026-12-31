<?php

namespace App\Queries\Admin;

use App\Enums\UserRole;
use App\Models\Organization;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every center of the platform, newest first, with its owner and its counts. The filters are the ones the
 * Organization model declares.
 */
final class ListOrganizationsQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Organization::$filters
     * @return LengthAwarePaginator<int, Organization>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Organization::query()
            ->with(['owner:id,organization_id,name,email,phone', 'subscription.plan:id,name'])
            ->withCount([
                'groups',
                'students',
                'users as assistants_count' => fn ($users) => $users->where('role', UserRole::ASSISTANT),
            ])
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
