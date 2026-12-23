<?php

namespace App\Rules\Groups;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

/**
 * Validates the start time of a new one-off session of a group: the slot must not overlap another active
 * session of the organization, and the group must not already hold a moved session at the same start.
 *
 * Needs the date and end time of the same form; when any of them is missing or malformed the rule stays
 * silent, because the field's own rules report it.
 */
final class SessionSlotIsFree implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    public function __construct(private readonly Group $group) {}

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
        $date = $this->data['date'] ?? null;
        $end = $this->data['end_time'] ?? null;

        if (! is_string($date) || ! is_string($value) || ! is_string($end)
            || ! Carbon::hasFormat($date, 'Y-m-d')
            || ! Carbon::hasFormat($value, 'H:i')
            || ! Carbon::hasFormat($end, 'H:i')
            || $end <= $value) {
            return;
        }

        $start = $value.':00';

        if (ClassSession::query()->active()->overlapping($date, $start, $end.':00')->exists()) {
            $fail('groups.session_overlap')->translate();

            return;
        }

        // A moved session keeps its row (it points to its makeup), and a group cannot have two rows
        // with the same date and start time. A cancelled one is brought back by AddExtraSession.
        $movedAtSameStart = $this->group->classSessions()
            ->whereDate('date', $date)
            ->where('start_time', $start)
            ->where('status', SessionStatus::MOVED)
            ->exists();

        if ($movedAtSameStart) {
            $fail('groups.session_exists')->translate();
        }
    }
}
