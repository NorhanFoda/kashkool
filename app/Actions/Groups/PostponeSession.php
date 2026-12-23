<?php

namespace App\Actions\Groups;

use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Postpones a planned session to a makeup: the original becomes "moved" and a new makeup session, linked
 * to it, is placed at the chosen date and time. Only a scheduled session with no attendance can be postponed.
 */
class PostponeSession
{
    public function __construct(private readonly PlaceSession $placeSession) {}

    /**
     * Returns the makeup session, or null when the session is no longer postponable. The check and the
     * update are one statement, so a concurrent attendance save cannot slip in between them.
     *
     * @param  array<string, mixed>  $data  Validated data: date, start_time and end_time of the makeup.
     */
    public function handle(ClassSession $session, array $data): ?ClassSession
    {
        return DB::transaction(function () use ($session, $data): ?ClassSession {
            $moved = ClassSession::query()
                ->whereKey($session->getKey())
                ->where('status', SessionStatus::SCHEDULED)
                ->whereDoesntHave('attendances')
                ->update(['status' => SessionStatus::MOVED]);

            if ($moved !== 1) {
                return null;
            }

            return $this->placeSession->handle(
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
        });
    }
}
