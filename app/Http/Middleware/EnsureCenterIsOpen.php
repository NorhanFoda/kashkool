<?php

namespace App\Http\Middleware;

use App\Queries\Subscriptions\CenterAccessQuery;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A center whose account was stopped by hand, or that has no trial or paid month covering today, sees the
 * lock screen and nothing else. Checked on every request from the center's own periods, so no scheduled job
 * is needed and a renewal or a lifted suspension opens the center at once. The result is kept on the request
 * for the shared page props (the trial banner).
 */
class EnsureCenterIsOpen
{
    public const ATTRIBUTE = 'center_access';

    public function __construct(private readonly CenterAccessQuery $centerAccess) {}

    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->user()?->organization;

        if ($organization === null) {
            return $next($request);
        }

        $access = ($this->centerAccess)($organization);
        $request->attributes->set(self::ATTRIBUTE, $access);

        if ($access['locked']) {
            return to_route('subscription.locked');
        }

        return $next($request);
    }
}
