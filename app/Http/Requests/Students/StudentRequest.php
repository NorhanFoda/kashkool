<?php

namespace App\Http\Requests\Students;

use App\Models\Guardian;
use App\Rules\Students\GroupExists;
use App\Rules\Students\GroupIsActive;
use App\Rules\Students\GuardianNamesMatch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudentRequest extends FormRequest
{
    /**
     * Phones are cleaned up before validation: spaces, dashes and a +20 prefix are accepted. Digits must be English.
     */
    protected function prepareForValidation(): void
    {
        $guardians = $this->input('guardians');

        if (! is_array($guardians)) {
            return;
        }

        $this->merge([
            'guardians' => array_map(
                fn (mixed $guardian): mixed => is_array($guardian)
                    ? [...$guardian, 'phone' => $this->normalizePhone($guardian['phone'] ?? null)]
                    : $guardian,
                $guardians,
            ),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var array<int|string, mixed> $guardians */
        $guardians = (array) $this->input('guardians', []);

        return [
            'name' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'guardians' => ['required', 'array', 'min:1', 'max:5'],
            'guardians.*.name' => ['required', 'string', 'max:255'],
            'guardians.*.phone' => ['required', 'string', 'regex:'.Guardian::LOCAL_PHONE_PATTERN],
            'guardians.*.relation' => ['nullable', 'string', 'max:30'],
            'primary_guardian' => ['required', Rule::in(array_keys($guardians))],
            // Implicit rule: asks the teacher to decide when a phone is already registered under another name.
            'guardian_name_conflict' => [new GuardianNamesMatch, Rule::in(['keep', 'rename'])],
            ...$this->enrollmentRules(),
        ];
    }

    /**
     * The group is chosen when the student is added; later enrollment changes are a separate screen.
     *
     * @return array<string, array<mixed>>
     */
    private function enrollmentRules(): array
    {
        if ($this->route('student') !== null) {
            return [];
        }

        return [
            'group_id' => ['nullable', 'integer', new GroupExists, new GroupIsActive],
            'custom_fee' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'guardians.required' => __('students.guardian_required'),
            'guardians.*.phone.regex' => __('students.phone_invalid'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('students.attributes.name'),
            'guardians' => __('students.attributes.guardians'),
            'guardians.*.name' => __('students.attributes.guardian_name'),
            'guardians.*.phone' => __('students.attributes.guardian_phone'),
            'primary_guardian' => __('students.attributes.primary_guardian'),
            'guardian_name_conflict' => __('students.attributes.guardian_name_conflict'),
            'custom_fee' => __('students.attributes.custom_fee'),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var array<int|string, mixed> $guardians */
                $guardians = (array) $this->input('guardians', []);

                $phones = collect($guardians)
                    ->filter(fn ($guardian): bool => is_array($guardian) && is_string($guardian['phone'] ?? null))
                    ->map(fn (array $guardian): string => $guardian['phone']);

                if ($phones->count() !== $phones->unique()->count()) {
                    $validator->errors()->add('guardians', __('students.duplicate_phone'));
                }
            },
        ];
    }

    private function normalizePhone(mixed $phone): mixed
    {
        if (! is_string($phone)) {
            return $phone;
        }

        $digits = (string) preg_replace('/[\s\-]/', '', $phone);

        return preg_match('/^\+?20(1[0125]\d{8})$/', $digits, $match) === 1 ? '0'.$match[1] : $digits;
    }
}
