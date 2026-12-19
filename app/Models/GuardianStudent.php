<?php

namespace App\Models;

use App\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Guardian <-> student link. A custom pivot so organization_id is stamped on attach().
 */
class GuardianStudent extends Pivot
{
    use BelongsToOrganization;

    protected $table = 'guardian_student';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }
}
