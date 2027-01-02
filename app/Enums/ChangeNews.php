<?php

namespace App\Enums;

/**
 * What the guardians are told when a session or a whole group changes. The value is also the key of its text.
 */
enum ChangeNews: string
{
    case SESSION_CANCELLED = 'session_cancelled';
    case SESSION_POSTPONED = 'session_postponed';
    case SESSION_RESTORED = 'session_restored';
    case SESSION_ADDED = 'session_added';
    case GROUP_STOPPED = 'group_stopped';
    case GROUP_RESUMED = 'group_resumed';
    case GROUP_RESCHEDULED = 'group_rescheduled';

    public function label(): string
    {
        return __('enums.change_news.'.$this->value);
    }

    public function messageType(): MessageType
    {
        return match ($this) {
            self::SESSION_CANCELLED, self::SESSION_POSTPONED, self::SESSION_RESTORED, self::SESSION_ADDED => MessageType::SESSION_CHANGE,
            self::GROUP_STOPPED, self::GROUP_RESUMED, self::GROUP_RESCHEDULED => MessageType::GROUP_CHANGE,
        };
    }

    /**
     * The earlier news this one takes back, if any: it goes only to the guardians whose last news was that one.
     */
    public function takesBack(): ?self
    {
        return match ($this) {
            self::SESSION_RESTORED => self::SESSION_CANCELLED,
            self::GROUP_RESUMED => self::GROUP_STOPPED,
            default => null,
        };
    }

    /**
     * The placeholders its text may use.
     *
     * @return list<string>
     */
    public function placeholders(): array
    {
        return match ($this) {
            self::SESSION_CANCELLED, self::SESSION_RESTORED, self::SESSION_ADDED => ['student', 'group', 'day', 'date', 'time', 'center'],
            self::SESSION_POSTPONED => ['student', 'group', 'day', 'date', 'time', 'new_day', 'new_date', 'new_time', 'center'],
            self::GROUP_STOPPED => ['student', 'group', 'day', 'date', 'center'],
            self::GROUP_RESUMED, self::GROUP_RESCHEDULED => ['student', 'group', 'schedule', 'next_session', 'center'],
        };
    }
}
