<?php

namespace App\Actions\Exams;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Exam;
use App\Models\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes an exam with its grades, its questions, its attached PDF and the grade messages nobody has opened yet.
 * Messages that were opened or sent stay in the log.
 */
class DeleteExam
{
    public function handle(Exam $exam): void
    {
        $paperPath = $exam->paper_path;

        DB::transaction(function () use ($exam): void {
            Message::query()
                ->where('exam_id', $exam->id)
                ->where('type', MessageType::GRADE)
                ->whereIn('status', [MessageStatus::PREPARED, MessageStatus::SKIPPED])
                ->delete();

            $exam->delete();
        });

        if ($paperPath !== null) {
            Storage::disk(Exam::PAPER_DISK)->delete($paperPath);
        }
    }
}
