<?php

namespace App\Concerns;

use App\Models\Organization;
use App\Models\Scopes\Global\OrganizationScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Tenant isolation: scopes reads to the current organization and stamps it on new rows.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model): void {
            if ($model->getAttribute('organization_id') !== null || ! Auth::hasUser()) {
                return;
            }

            /** @var User $user */
            $user = Auth::user();

            $model->setAttribute('organization_id', $user->organization_id);
        });
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
