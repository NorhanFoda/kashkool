<?php

namespace App\Http\Requests\Groups;

use App\Enums\FeeType;
use App\Enums\Weekday;
use App\Models\Group;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Date;
use Illuminate\Validation\Validator;

class GroupRequest extends FormRequest
{
    /**
     * Only monthly fees have a due day, so it is dropped for per-session fees before it is validated.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('fee_type') === FeeType::PER_SESSION->value) {
            $this->merge(['due_day' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', 'max:255'],
            'fee_type' => ['required', Rule::enum(FeeType::class)],
            'fee_amount' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'due_day' => [
                Rule::requiredIf(fn (): bool => $this->input('fee_type') === FeeType::MONTHLY->value),
                'nullable',
                'integer',
                'between:1,7',
            ],
            'starts_on' => ['required', $this->startsOnRule()],
            'term_months' => ['required', 'integer', 'between:1,12'],
            'schedules' => ['required', 'array', 'min:1', 'max:14'],
            'schedules.*.weekday' => ['required', Rule::enum(Weekday::class)],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
        ];
    }

    /**
     * A new term cannot start in the past, but a group keeps its current start date when only other
     * fields change.
     */
    private function startsOnRule(): Date
    {
        $rule = Rule::date()->format('Y-m-d');
        $group = $this->route('group');

        $unchanged = $group instanceof Group && $group->starts_on->toDateString() === $this->input('starts_on');

        return $unchanged ? $rule : $rule->afterOrEqual(Carbon::today());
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
