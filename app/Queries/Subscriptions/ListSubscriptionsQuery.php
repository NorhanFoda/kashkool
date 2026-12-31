<?php

namespace App\Queries\Subscriptions;

use App\Models\Subscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every period of every center, newest first. The filters are the ones the Subscription model declares.
 */
final class ListSubscriptionsQuery
{
    /**
     * @param  array<string, mixed>  $filters  Filter name => value, see Subscription::$filters
     * @return LengthAwarePaginator<int, Subscription>
     */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        return Subscription::query()
            ->with(['organization:id,name', 'plan:id,name'])
            ->filter($filters)
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
