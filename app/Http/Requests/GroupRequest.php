<?php

namespace App\Http\Requests;

use App\Enums\Weekday;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GroupRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', 'max:255'],
            'schedules' => ['required', 'array', 'min:1', 'max:14'],
            'schedules.*.weekday' => ['required', Rule::enum(Weekday::class)],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var array<int|string, mixed> $schedules */
                $schedules = (array) $this->input('schedules', []);

                $slots = collect($schedules)
                    ->filter(fn ($slot): bool => is_array($slot))
                    ->map(fn (array $slot): string => ($slot['weekday'] ?? '').'|'.($slot['start_time'] ?? ''));

                if ($slots->count() !== $slots->unique()->count()) {
                    $validator->errors()->add('schedules', __('groups.duplicate_slot'));
                }
            },
        ];
    }
}
