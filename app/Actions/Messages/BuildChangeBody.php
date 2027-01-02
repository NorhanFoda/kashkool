<?php

namespace App\Actions\Messages;

use App\Enums\ChangeNews;
use App\Enums\Weekday;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\GroupSchedule;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Queries\Groups\UpcomingSessionsQuery;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Writes what a guardian is told when a session or a group changes, from the organization's text (its own or the
 * built-in one).
 */
class BuildChangeBody
{
    public function __construct(private readonly UpcomingSessionsQuery $upcomingSessions) {}

    /**
     * @param  array<int, string>  $students  The names of the guardian's children in the group.
     * @param  CarbonInterface|null  $on  The day a group was stopped; today by default.
     * @return string|null Empty when there is nothing to tell (a postponed session without its makeup).
     */
    public function handle(ChangeNews $news, ClassSession|Group $subject, array $students, Organization $organization, ?CarbonInterface $on = null): ?string
    {
        $details = $subject instanceof ClassSession
            ? $this->sessionDetails($news, $subject)
            : $this->groupDetails($news, $subject, $on ?? today());

        if ($details === null) {
            return null;
        }

        return Message::renderTemplate($organization->messageTemplate($news), [
            'student' => implode(' و', $students),
            'group' => $subject instanceof ClassSession ? $subject->group->name : $subject->name,
            'center' => $organization->name,
            ...$details,
        ]);
    }

    /**
     * The text an existing message would get today.
     */
    public function forMessage(Message $message): ?string
    {
        $subject = $message->classSession ?? $message->group;

        if ($message->news === null || $subject === null || $message->student === null) {
            return null;
        }

        $students = Student::query()->whereHas('guardians', fn ($guardians) => $guardians->whereKey($message->guardian_id));

        if ($subject instanceof ClassSession) {
            $students->onRosterOf($subject->sessionToAttend());
        } else {
            $students->enrolledNowIn($subject);
        }

        $names = $students->orderBy('name')->get()->map(fn (Student $student): string => $student->name)->all();

        // A child who left the group since then is still the one the message is about.
        return $this->handle($message->news, $subject, $names === [] ? [$message->student->name] : $names, $message->organization, $message->created_at);
    }

    /**
     * @return array<string, string>|null
     */
    private function sessionDetails(ChangeNews $news, ClassSession $session): ?array
    {
        if ($news !== ChangeNews::SESSION_POSTPONED) {
            return $this->slot($session);
        }

        $makeup = $session->makeup;

        if ($makeup === null) {
            return null;
        }

        $new = $this->slot($makeup);

        return [...$this->slot($session), 'new_day' => $new['day'], 'new_date' => $new['date'], 'new_time' => $new['time']];
    }

    /**
     * @return array<string, string>
     */
    private function groupDetails(ChangeNews $news, Group $group, CarbonInterface $on): array
    {
        if ($news === ChangeNews::GROUP_STOPPED) {
            return $this->day($on);
        }

        return ['schedule' => $this->schedule($group), 'next_session' => $this->nextSession($group)];
    }

    /**
     * One line per weekly time, the week starting on Saturday.
     */
    private function schedule(Group $group): string
    {
        return $group->schedules()
            ->orderBy('start_time')
            ->get()
            ->sortBy(fn (GroupSchedule $slot): int => ($slot->weekday + 1) % 7)
            ->map(fn (GroupSchedule $slot): string => '- '.Weekday::from($slot->weekday)->label().' من '.$this->time($slot->start_time).' لـ '.$this->time($slot->end_time))
            ->implode("\n");
    }

    private function nextSession(Group $group): string
    {
        // Today's session counts only until it starts.
        $next = ($this->upcomingSessions)($group)
            ->first(fn (ClassSession $session): bool => $session->date->isAfter(today()) || $session->start_time > now()->format('H:i:s'));

        if ($next === null) {
            return 'هنبلغ حضرتك بميعادها';
        }

        $slot = $this->slot($next);

        return 'يوم '.$slot['day'].' '.$slot['date'].' الساعة '.$slot['time'];
    }

    /**
     * @return array{day: string, date: string, time: string}
     */
    private function slot(ClassSession $session): array
    {
        return [...$this->day($session->date), 'time' => $this->time($session->start_time)];
    }

    private function time(string $time): string
    {
        $parsed = Carbon::parse($time);

        return $parsed->format('g:i').' '.($parsed->hour < 12 ? 'صباحًا' : 'مساءً');
    }

    /**
     * @return array{day: string, date: string}
     */
    private function day(CarbonInterface $date): array
    {
        return ['day' => Weekday::from($date->dayOfWeek)->label(), 'date' => $date->format('d/m/Y')];
    }
}
