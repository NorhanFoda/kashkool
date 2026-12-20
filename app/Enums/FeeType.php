<?php

namespace App\Enums;

enum FeeType: string
{
    case MONTHLY = 'monthly';
    case PER_SESSION = 'per_session';

    public function label(): string
    {
        return __('enums.fee_type.'.$this->value);
    }

    /**
     * Options for a select in the frontend.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
