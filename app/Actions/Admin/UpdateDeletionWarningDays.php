<?php

namespace App\Actions\Admin;

use App\Models\PlatformSetting;

class UpdateDeletionWarningDays
{
    public function handle(int $days): void
    {
        PlatformSetting::query()->updateOrCreate(
            ['key' => PlatformSetting::DELETION_WARNING_DAYS],
            ['value' => (string) $days],
        );
    }
}
