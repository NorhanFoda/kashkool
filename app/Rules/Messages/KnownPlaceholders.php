<?php

namespace App\Rules\Messages;

use App\Models\Message;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A message template may only use the placeholders the system fills in, such as {student}.
 */
final class KnownPlaceholders implements ValidationRule
{
    /**
     * @param  list<string>  $allowed  The placeholder names this text may use.
     */
    public function __construct(private readonly array $allowed = Message::PLACEHOLDERS) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        preg_match_all('/\{([^{}]*)\}/', $value, $matches);

        $unknown = array_values(array_unique(array_diff($matches[1], $this->allowed)));

        if ($unknown !== []) {
            $fail(__('messages.unknown_placeholder', [
                'names' => implode('، ', array_map(fn (string $name): string => '{'.$name.'}', $unknown)),
            ]));
        }
    }
}
