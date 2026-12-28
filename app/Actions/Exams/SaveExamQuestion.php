<?php

namespace App\Actions\Exams;

use App\Models\Exam;
use App\Models\ExamQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds a question at the end of an exam, or changes one. The texts are cleaned here, whatever the browser sent.
 */
class SaveExamQuestion
{
    public function __construct(private readonly SanitizeRichText $sanitize) {}

    /**
     * @param  array<string, mixed>  $data  Validated data: question, answer (optional) and points.
     */
    public function handle(Exam $exam, ExamQuestion $question, array $data): ExamQuestion
    {
        $text = $this->sanitize->handle(is_string($data['question'] ?? null) ? $data['question'] : null);

        if ($text === '') {
            throw ValidationException::withMessages(['question' => __('exams.question_empty')]);
        }

        $answer = $this->sanitize->handle(is_string($data['answer'] ?? null) ? $data['answer'] : null);

        return DB::transaction(function () use ($exam, $question, $data, $text, $answer): ExamQuestion {
            $question->fill([
                'question' => $text,
                'answer' => $answer === '' ? null : $answer,
                'points' => $data['points'],
            ]);

            if (! $question->exists) {
                // The exam row is locked so two questions added at once do not get the same position.
                Exam::query()->whereKey($exam->id)->lockForUpdate()->value('id');

                $question->organization_id = $exam->organization_id;
                $question->exam_id = $exam->id;
                $question->position = ((int) ExamQuestion::query()->where('exam_id', $exam->id)->max('position')) + 1;
            }

            $question->save();

            return $question;
        });
    }
}
