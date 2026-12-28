<?php

namespace App\Enums;

/**
 * How long a charge has been overdue, for the overdue list filter.
 */
enum OverdueAge: string
{
    case ALL = 'all';
    case WEEK = 'week';
    case MONTH = 'month';
    case OLDER = 'older';

    /**
     * Days late from and to (inclusive); null means no limit on that side.
     *
     * @return array{0: int|null, 1: int|null}
     */
    public function days(): array
    {
        return match ($this) {
            self::ALL => [null, null],
            self::WEEK => [1, 7],
            self::MONTH => [8, 30],
            self::OLDER => [31, null],
        };
    }
}
