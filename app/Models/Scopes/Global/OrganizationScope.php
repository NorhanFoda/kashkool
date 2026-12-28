<?php

namespace App\Models\Scopes\Global;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * @implements Scope<Model>
 */
class OrganizationScope implements Scope
{
    /**
     * Limit every query to the authenticated user's organization.
     *
     * Fails closed: a logged-in user without an organization matches no rows. The super admin is the one exception.
     * Console and queue contexts have no user, so they must scope explicitly.
     *
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::hasUser()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        // The platform owner sees every organization's data (BRD section 5, tenant isolation).
        if ($user->isSuperAdmin()) {
            return;
        }

        $builder->where($model->qualifyColumn('organization_id'), $user->organization_id);
    }
}
