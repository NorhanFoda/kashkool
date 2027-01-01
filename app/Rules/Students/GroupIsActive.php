<?php

namespace App\Rules\Students;

use App\Enums\GroupStatus;
use App\Models\Group;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A student is not added to a stopped group. A group that does not exist is reported by GroupExists.
 */
final class GroupIsActive implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_numeric($value) && Group::query()->whereKey($value)->where('status', GroupStatus::INACTIVE)->exists()) {
            $fail(__('groups.inactive'));
        }
    }
}
