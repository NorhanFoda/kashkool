<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A setting of the whole platform that the super admin can change. Global: no tenant scope.
 *
 * @property string $key
 * @property string $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value'])]
class PlatformSetting extends Model
{
    public const DELETION_WARNING_DAYS = 'deletion_warning_days';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';
}
