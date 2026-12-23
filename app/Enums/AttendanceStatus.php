<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'present';
    case ABSENT = 'absent';
    case LATE = 'late';

    public function label(): string
    {
        return __('enums.attendance_status.'.$this->value);
    }

    /**
     * The next status when the teacher taps a student: present, then absent, then late, then present again.
     */
    public function next(): self
    {
        return match ($this) {
            self::PRESENT => self::ABSENT,
            self::ABSENT => self::LATE,
            self::LATE => self::PRESENT,
        };
    }
}
