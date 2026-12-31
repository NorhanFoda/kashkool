<?php

namespace App\Http\Middleware;

use App\Http\Resources\Subscriptions\CenterAccessResource;
use App\Queries\Notifications\UnreadNotificationsCountQuery;
use App\Queries\Subscriptions\CenterAccessQuery;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly CenterAccessQuery $centerAccess,
        private readonly UnreadNotificationsCountQuery $unreadNotifications,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'subscription' => fn (): ?array => $this->subscription($request),
            'adminNotifications' => fn (): ?array => $request->user()?->isSuperAdmin() ? ['unread' => ($this->unreadNotifications)()] : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Where the center stands (the trial banner reads it). Empty for guests and the super admin. Reuses the
     * result the lock middleware already computed for this request.
     *
     * @return array<string, mixed>|null
     */
    private function subscription(Request $request): ?array
    {
        $organization = $request->user()?->organization;

        if ($organization === null) {
            return null;
        }

        $access = $request->attributes->get(EnsureCenterIsOpen::ATTRIBUTE) ?? ($this->centerAccess)($organization);

        return (new CenterAccessResource($access))->resolve($request);
    }
}
