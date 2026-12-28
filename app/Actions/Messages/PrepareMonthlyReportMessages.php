<?php

namespace App\Actions\Messages;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Queries\Reports\StudentMonthFiguresQuery;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

/**
 * Prepares the monthly report message of each given student for every guardian, when the organization has
 * monthly reports switched on.
 *
 * Safe to run again: an existing message is kept, one nobody has opened follows the current figures, and one
 * that was opened, sent or rewritten by hand is left alone. A guardian who opted out gets a skipped row and
 * never a message to send.
 */
class PrepareMonthlyReportMessages
{
    public function __construct(
        private readonly StudentMonthFiguresQuery $figures,
        private readonly BuildMonthlyReportBody $buildBody,
    ) {}

    /**
     * @param  iterable<Student>  $students
     * @return int How many messages are newly ready to send.
     */
    public function handle(iterable $students, CarbonInterface $month): int
    {
        $students = EloquentCollection::make($students)->values();

        if ($students->isEmpty()) {
            return 0;
        }

        $period = $month->copy()->startOfMonth();

        return DB::transaction(function () use ($students, $period): int {
            $organization = Organization::query()->whereKey($students->firstOrFail()->organization_id)->firstOrFail();

            if (! $organization->notificationEnabled(MessageType::MONTHLY_REPORT)) {
                return 0;
            }

            $students->load('guardians');
            $figures = ($this->figures)($students->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(), $period);

            $prepared = 0;

            foreach ($students as $student) {
                $body = $this->buildBody->handle($student, $period, $figures[$student->id], $organization);

                foreach ($student->guardians as $guardian) {
                    $message = Message::query()
                        ->where('student_id', $student->id)
                        ->where('guardian_id', $guardian->id)
                        ->where('type', MessageType::MONTHLY_REPORT)
                        ->whereDate('period', $period->toDateString())
                        ->first();

                    if ($message === null) {
                        $message = new Message([
                            'student_id' => $student->id,
                            'guardian_id' => $guardian->id,
                            'type' => MessageType::MONTHLY_REPORT,
                            'period' => $period,
                            'body' => $body,
                            'status' => $guardian->hasOptedOut() ? MessageStatus::SKIPPED : MessageStatus::PREPARED,
                        ]);
                        $message->organization_id = $student->organization_id;
                        $message->save();

                        if ($message->status === MessageStatus::PREPARED) {
                            $prepared++;
                        }
                    } elseif (! $message->body_edited && $message->status === MessageStatus::PREPARED && $message->body !== $body) {
                        $message->update(['body' => $body]);
                    }
                }
            }

            return $prepared;
        });
    }
}
