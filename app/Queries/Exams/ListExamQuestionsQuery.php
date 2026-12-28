<?php

namespace App\Queries\Exams;

use App\Models\Exam;
use App\Models\ExamQuestion;
use Illuminate\Database\Eloquent\Collection;

/**
 * The questions of one exam in their order.
 */
final class ListExamQuestionsQuery
{
    /**
     * @return Collection<int, ExamQuestion>
     */
    public function __invoke(Exam $exam): Collection
    {
        return $exam->questions()->get();
    }
}
