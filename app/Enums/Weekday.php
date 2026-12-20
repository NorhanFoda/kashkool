<?php

namespace App\Enums;

/**
 * Day of week as Carbon's dayOfWeek: 0 = Sunday ... 6 = Saturday.
 */
enum Weekday: int
{
    case SUNDAY = 0;
    case MONDAY = 1;
    case TUESDAY = 2;
    case WEDNESDAY = 3;
    case THURSDAY = 4;
    case FRIDAY = 5;
    case SATURDAY = 6;

    public function label(): string
    {
        return __('enums.weekday.'.$this->value);
    }

    /**
     * Options for a select in the frontend, starting from Saturday (the Egyptian week).
     *
     * @return list<array{value: int, label: string}>
     */
    public static function options(): array
    {
        $order = [self::SATURDAY, self::SUNDAY, self::MONDAY, self::TUESDAY, self::WEDNESDAY, self::THURSDAY, self::FRIDAY];

        return array_map(
            fn (self $day): array => ['value' => $day->value, 'label' => $day->label()],
            $order,
        );
    }
}
