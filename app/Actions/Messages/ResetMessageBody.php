<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Models\Charge;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Message;
use App\Queries\Reports\StudentMonthFiguresQuery;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Puts a hand-edited message back to the text the center's template gives today.
 */
class ResetMessageBody
{
    public function __construct(
        private readonly BuildAttendanceMessageBody $buildBody,
        private readonly BuildPaymentReminderBody $buildReminderBody,
        private readonly BuildGradeMessageBody $buildGradeBody,
        private readonly BuildMonthlyReportBody $buildReportBody,
        private readonly BuildChangeBody $buildChangeBody,
        private readonly StudentMonthFiguresQuery $figures,
    ) {}

    /**
     * @return bool False when the message can no longer be reset (sent, skipped or not about a session, a charge, an exam or a month).
     */
    public function handle(Message $message): bool
    {
        return DB::transaction(function () use ($message): bool {
            $current = Message::query()
                ->whereKey($message->getKey())
                ->with(['student', 'classSession.group', 'organization'])
                ->lockForUpdate()
                ->first();

            if ($current === null
                || ! in_array($current->status, [MessageStatus::PREPARED, MessageStatus::OPENED], true)
                || $current->student_id === null) {
                return false;
            }

            $body = match (true) {
                $current->charge_id !== null => $this->reminderBody($current),
                $current->exam_id !== null => $this->gradeBody($current),
                $current->period !== null => $this->reportBody($current, $current->period),
                $current->news !== null => $this->buildChangeBody->forMessage($current),
                default => $this->attendanceBody($current),
            };

            if ($body === null) {
                return false;
            }

            $current->update(['body' => $body, 'body_edited' => false]);

            return true;
        });
    }

    private function attendanceBody(Message $message): ?string
    {
        if ($message->class_session_id === null) {
            return null;
        }

        return $this->buildBody->handle($message->type, $message->classSession, $message->student, $message->organization);
    }

    private function reminderBody(Message $message): ?string
    {
        $charge = Charge::query()
            ->whereKey($message->charge_id)
            ->withSum('payments as paid_amount', 'amount')
            ->withSum('payments as discount_amount', 'discount')
            ->first();

        return $charge === null || $charge->balance() === 0 ? null : $this->buildReminderBody->handle($charge, $message->organization);
    }

    private function reportBody(Message $message, CarbonInterface $period): string
    {
        $studentId = (int) $message->student_id;
        $figures = ($this->figures)([$studentId], $period);

        return $this->buildReportBody->handle($message->student, $period, $figures[$studentId], $message->organization);
    }

    private function gradeBody(Message $message): ?string
    {
        $exam = Exam::query()->with('group')->whereKey($message->exam_id)->first();

        if ($exam === null) {
            return null;
        }

        $grade = Grade::query()->where('exam_id', $exam->id)->where('student_id', $message->student_id)->first();

        return $grade === null ? null : $this->buildGradeBody->handle($exam, $message->student, $grade->score, $message->organization);
    }
}
