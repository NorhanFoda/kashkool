<?php

namespace App\Actions\Groups;

use App\Actions\Messages\PrepareChangeMessages;
use App\Enums\ChangeNews;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gives a planned or cancelled session a new date: it becomes "moved" and a new makeup session, linked to it, is
 * placed at the chosen date and time. Only a session with no attendance can be moved.
 * A message with the new date and time is prepared for each guardian of the group.
 */
class PostponeSession
{
    public function __construct(
        private readonly PlaceSession $placeSession,
        private readonly PrepareChangeMessages $prepareMessages,
    ) {}

    /**
     * Returns how many messages are ready to send, or null when the session is no longer postponable. The check
     * and the update are one statement, so a concurrent attendance save cannot slip in between them.
     *
     * @param  array<string, mixed>  $data  Validated data: date, start_time and end_time of the makeup.
     */
    public function handle(ClassSession $session, array $data): ?int
    {
        return DB::transaction(function () use ($session, $data): ?int {
            $moved = ClassSession::query()
                ->whereKey($session->getKey())
                ->whereIn('status', [SessionStatus::SCHEDULED, SessionStatus::CANCELLED])
                ->whereDoesntHave('attendances')
                ->update(['status' => SessionStatus::MOVED]);

            if ($moved !== 1) {
                return null;
            }

            $this->placeSession->handle(
                $session->group,
                (string) $data['date'],
                Carbon::parse((string) $data['start_time'])->format('H:i:s'),
                [
                    'end_time' => Carbon::parse((string) $data['end_time'])->format('H:i:s'),
                    'status' => SessionStatus::SCHEDULED,
                    'source' => SessionSource::MAKEUP,
                    'rescheduled_from_id' => $session->getKey(),
                ],
            );

            return $this->prepareMessages->handle(ChangeNews::SESSION_POSTPONED, $session->refresh());
        });
    }
}
