<?php

namespace App\Actions\Groups;

use App\Actions\Messages\PrepareChangeMessages;
use App\Enums\ChangeNews;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Group;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Adds a one-off session to a group, outside its weekly slots, and tells the guardians its date and time. Adding it
 * at the time of a cancelled weekly session brings that session back instead, and only the guardians who were told
 * it was cancelled are told it is back.
 */
class AddExtraSession
{
    public function __construct(
        private readonly PlaceSession $placeSession,
        private readonly PrepareChangeMessages $prepareMessages,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated data: date, start_time and end_time.
     * @return int How many messages are ready to send.
     */
    public function handle(Group $group, array $data): int
    {
        return DB::transaction(function () use ($group, $data): int {
            $session = $this->placeSession->handle(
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

            // Guardians expect a session at a weekly time anyway; at any other time they have to be told.
            $isWeekly = ! $session->wasRecentlyCreated && $group->schedules()
                ->where('weekday', $session->date->dayOfWeek)
                ->where('start_time', $session->start_time)
                ->exists();

            return $this->prepareMessages->handle($isWeekly ? ChangeNews::SESSION_RESTORED : ChangeNews::SESSION_ADDED, $session);
        });
    }
}
