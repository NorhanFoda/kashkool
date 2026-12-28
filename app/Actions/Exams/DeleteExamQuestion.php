<?php

namespace App\Actions\Exams;

use App\Models\ExamQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a question and closes the gap in the numbering of the others.
 */
class DeleteExamQuestion
{
    public function handle(ExamQuestion $question): void
    {
        DB::transaction(function () use ($question): void {
            $question->delete();

            ExamQuestion::query()
                ->where('exam_id', $question->exam_id)
                ->orderBy('position')
                ->orderBy('id')
                ->pluck('id')
                ->each(fn (int $id, int $index) => ExamQuestion::query()->whereKey($id)->update(['position' => $index + 1]));
        });
    }
}
