<?php

namespace App\Rules\Students;

use App\Models\Group;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The group must belong to the current organization (the tenant scope on Group does the filtering).
 */
final class GroupExists implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! Group::query()->whereKey($value)->exists()) {
            $fail(__('students.group_invalid'));
        }
    }
}
