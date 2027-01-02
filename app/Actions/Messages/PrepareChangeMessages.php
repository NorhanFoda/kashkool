<?php

namespace App\Actions\Messages;

use App\Enums\ChangeNews;
use App\Enums\MessageStatus;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Tells the guardians of a group that a session or the whole group changed: one message per guardian, even when two
 * of their children are in the group. A guardian who opted out gets a skipped row and nothing to send.
 *
 * Only the latest news goes out. Earlier news about the same session or group that nobody opened is removed, and a
 * guardian who already knows the latest news is not told again. News that takes back earlier news (a session or a
 * group is back) goes only to the guardians who were told the earlier one. Opened and sent messages stay as history.
 */
class PrepareChangeMessages
{
    public function __construct(private readonly BuildChangeBody $buildBody) {}

    /**
     * @param  ClassSession|Group  $subject  Already changed.
     * @param  bool  $toEveryone  Tell also the guardians who never heard the earlier news this one takes back.
     * @return int How many messages are newly ready to send.
     */
    public function handle(ChangeNews $news, ClassSession|Group $subject, bool $toEveryone = false): int
    {
        return DB::transaction(function () use ($news, $subject, $toEveryone): int {
            $type = $news->messageType();
            $about = $subject instanceof ClassSession ? ['class_session_id' => $subject->id] : ['group_id' => $subject->id];

            $unopened = Message::query()
                ->where($about)
                ->where('type', $type)
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED]);

            // An extra session cancelled before anyone heard of it is no news to them.
            $neverHeardOfIt = $news === ChangeNews::SESSION_CANCELLED
                ? (clone $unopened)->where('news', ChangeNews::SESSION_ADDED)->pluck('guardian_id')->all()
                : [];

            $unopened->delete();

            $organization = Organization::query()->whereKey($subject->organization_id)->firstOrFail();

            if (! $organization->notificationEnabled($type) || $this->isPast($news, $subject)) {
                return 0;
            }

            // The last one wins: what each guardian was told most recently.
            $told = Message::query()->where($about)->where('type', $type)->orderBy('revision')->get()->keyBy('guardian_id');
            $prepared = 0;

            foreach ($this->families($subject) as $family) {
                $guardian = $family['guardian'];
                $last = $told->get($guardian->id);

                $takesBack = $toEveryone ? null : $news->takesBack();

                // Someone who still thinks the group is stopped has to hear it is back; that text has the times too.
                $tell = $news === ChangeNews::GROUP_RESCHEDULED && $last?->news === ChangeNews::GROUP_STOPPED
                    ? ChangeNews::GROUP_RESUMED
                    : $news;

                if (($last?->news === $tell && $tell !== ChangeNews::GROUP_RESCHEDULED)
                    || ($takesBack !== null && $last?->news !== $takesBack)
                    || ($last === null && in_array($guardian->id, $neverHeardOfIt, true))) {
                    continue;
                }

                $body = $this->buildBody->handle($tell, $subject, $family['names'], $organization);

                if ($body === null) {
                    return 0;
                }

                // The times can change more than once: the same news is skipped only when it says the same times.
                if ($last?->news === $tell && $last->body === $body) {
                    continue;
                }

                $message = new Message([
                    ...$about,
                    'guardian_id' => $guardian->id,
                    'student_id' => $family['student_id'],
                    'type' => $type,
                    'news' => $tell,
                    'revision' => $last === null ? 0 : $last->revision + 1,
                    'body' => $body,
                    'status' => $guardian->hasOptedOut() ? MessageStatus::SKIPPED : MessageStatus::PREPARED,
                ]);
                $message->organization_id = $subject->organization_id;
                $message->save();

                if ($message->status === MessageStatus::PREPARED) {
                    $prepared++;
                }
            }

            return $prepared;
        });
    }

    /**
     * A session whose day has passed has no one left to warn; a postponed one still has its makeup ahead.
     */
    private function isPast(ChangeNews $news, ClassSession|Group $subject): bool
    {
        return $subject instanceof ClassSession
            && $news !== ChangeNews::SESSION_POSTPONED
            && $subject->date->lt(today());
    }

    /**
     * The guardians to tell, each with the names of their children in the group.
     *
     * @return array<int, array{guardian: Guardian, student_id: int, names: array<int, string>}>
     */
    private function families(ClassSession|Group $subject): array
    {
        $students = Student::query()->with('guardians')->orderBy('name');

        if ($subject instanceof ClassSession) {
            $students->onRosterOf($subject->sessionToAttend());
        } else {
            $students->enrolledNowIn($subject);
        }

        $families = [];

        foreach ($students->get() as $student) {
            foreach ($student->guardians as $guardian) {
                $names = $families[$guardian->id]['names'] ?? [];
                $names[] = $student->name;

                $families[$guardian->id] = [
                    'guardian' => $guardian,
                    'student_id' => $families[$guardian->id]['student_id'] ?? $student->id,
                    'names' => $names,
                ];
            }
        }

        return $families;
    }
}
