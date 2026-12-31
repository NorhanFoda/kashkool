<?php

namespace App\Queries\Admin;

use App\Models\PlatformSetting;

/**
 * How many days before a center is deleted the super admin is warned: the saved setting, or the configured default.
 */
final class DeletionWarningDaysQuery
{
    public function __invoke(): int
    {
        $saved = PlatformSetting::query()->whereKey(PlatformSetting::DELETION_WARNING_DAYS)->value('value');

        return is_numeric($saved) ? (int) $saved : (int) config('kashkool.deletion_warning_days');
    }
}
