<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The center screens belong to centers. The super admin has no center, so it is sent to the administration
 * instead of seeing every center's rows mixed on a center page.
 */
class EnsureTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuperAdmin()) {
            return to_route('admin.index');
        }

        return $next($request);
    }
}
