<?php

namespace App\Actions\Groups;

use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Support\Carbon;

/**
 * Adds a one-off session to a group, outside its weekly slots.
 */
class AddExtraSession
{
    public function __construct(private readonly PlaceSession $placeSession) {}

    /**
     * @param  array<string, mixed>  $data  Validated data: date, start_time and end_time.
     */
    public function handle(Group $group, array $data): ClassSession
    {
        return $this->placeSession->handle(
            $group,
            (string) $data['date'],
            Carbon::parse((string) $data['start_time'])->format('H:i:s'),
            [
                'end_time' => Carbon::parse((string) $data['end_time'])->format('H:i:s'),
                'status' => SessionStatus::SCHEDULED,
                'source' => SessionSource::EXTRA,
                'rescheduled_from_id' => null,
            ],
        );
    }
}
