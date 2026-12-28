<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Message;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * Brings the grade messages of an exam in line with its grades: one message per guardian of every graded
 * student, when the organization has grade messages switched on.
 *
 * Safe to run again: existing messages are kept, a message nobody has opened follows the current grade and
 * text, one that was opened, sent or rewritten by hand is left alone, and an unopened message whose grade
 * was removed disappears. A guardian who opted out gets a skipped row and never a message to send.
 */
class PrepareGradeMessages
{
    public function __construct(private readonly BuildGradeMessageBody $buildBody) {}

    /**
     * @param  bool  $createMissing  False only refreshes existing messages and adds none.
     * @return int How many messages are newly ready to send.
     */
    public function handle(Exam $exam, bool $createMissing = true): int
    {
        return DB::transaction(function () use ($exam, $createMissing): int {
            $organization = Organization::query()->whereKey($exam->organization_id)->firstOrFail();
            $create = $createMissing && $organization->notificationEnabled(MessageType::GRADE);

            $grades = Grade::query()->where('exam_id', $exam->id)->with('student.guardians')->get();

            $keep = [];
            $prepared = 0;

            foreach ($grades as $grade) {
                foreach ($grade->student->guardians as $guardian) {
                    $body = $this->buildBody->handle($exam, $grade->student, $grade->score, $organization);

                    $keys = [
                        'exam_id' => $exam->id,
                        'student_id' => $grade->student_id,
                        'guardian_id' => $guardian->id,
                        'type' => MessageType::GRADE,
                    ];

                    $message = Message::query()->where($keys)->first();

                    if ($message === null) {
                        if (! $create) {
                            continue;
                        }

                        $message = new Message([
                            ...$keys,
                            'body' => $body,
                            'status' => $guardian->hasOptedOut() ? MessageStatus::SKIPPED : MessageStatus::PREPARED,
                        ]);
                        $message->organization_id = $exam->organization_id;
                        $message->save();

                        if ($message->status === MessageStatus::PREPARED) {
                            $prepared++;
                        }
                    } elseif (! $message->body_edited && $message->status === MessageStatus::PREPARED && $message->body !== $body) {
                        $message->update(['body' => $body]);
                    }

                    $keep[] = $message->id;
                }
            }

            Message::query()
                ->where('exam_id', $exam->id)
                ->where('type', MessageType::GRADE)
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
                ->whereNotIn('id', $keep)
                ->delete();

            return $prepared;
        });
    }
}
