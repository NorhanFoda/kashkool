<?php

namespace App\Actions\Exams;

use App\Enums\MoveDirection;
use App\Models\ExamQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Moves a question one place up or down by swapping it with its neighbour. At either end nothing happens.
 */
class MoveExamQuestion
{
    public function handle(ExamQuestion $question, MoveDirection $direction): void
    {
        DB::transaction(function () use ($question, $direction): void {
            $up = $direction === MoveDirection::UP;

            $neighbour = ExamQuestion::query()
                ->where('exam_id', $question->exam_id)
                ->where('position', $up ? '<' : '>', $question->position)
                ->orderBy('position', $up ? 'desc' : 'asc')
                ->first();

            if ($neighbour === null) {
                return;
            }

            [$question->position, $neighbour->position] = [$neighbour->position, $question->position];

            $question->save();
            $neighbour->save();
        });
    }
}
