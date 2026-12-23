<?php

namespace App\Rules\Students;

use App\Models\Guardian;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone that is already registered under a different name is never reused silently. The rule fails
 * with a message naming the registered guardian until the teacher chooses `keep` or `rename`.
 *
 * Implicit, so it runs even when the choice was not submitted yet.
 */
final class GuardianNamesMatch implements DataAwareRule, ValidationRule
{
    public bool $implicit = true;

    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (in_array($value, ['keep', 'rename'], true) || ! is_array($this->data['guardians'] ?? null)) {
            return;
        }

        $rows = collect($this->data['guardians'])
            ->filter(fn (mixed $row): bool => is_array($row)
                && is_string($row['name'] ?? null)
                && is_string($row['phone'] ?? null)
                && preg_match(Guardian::LOCAL_PHONE_PATTERN, $row['phone']) === 1);

        if ($rows->isEmpty()) {
            return;
        }

        $registered = Guardian::query()
            ->whereIn('phone', $rows->map(fn (array $row): string => Guardian::toE164($row['phone']))->all())
            ->get()
            ->keyBy('phone');

        $messages = $rows
            ->map(function (array $row) use ($registered): array|string|null {
                $guardian = $registered->get(Guardian::toE164($row['phone']));

                return $guardian !== null && $this->normalize($guardian->name) !== $this->normalize($row['name'])
                    ? __('students.name_conflict', ['phone' => $row['phone'], 'name' => $guardian->name])
                    : null;
            })
            ->filter()
            ->values();

        if ($messages->isNotEmpty()) {
            $fail($messages->implode(' '));
        }
    }

    private function normalize(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
