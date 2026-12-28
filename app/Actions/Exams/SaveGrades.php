<?php

namespace App\Actions\Exams;

use App\Actions\Messages\PrepareGradeMessages;
use App\Models\Exam;
use App\Models\Grade;
use Illuminate\Support\Facades\DB;

/**
 * Saves the grades typed for an exam. An empty score means the student did not sit the exam: no grade is kept
 * and no message goes out. Students that are not in the list are left as they are. Afterwards the grade
 * messages follow the grades: new ones are prepared for every guardian when asked to, unopened ones follow a
 * changed score, and unopened ones of a removed grade disappear.
 */
class SaveGrades
{
    public function __construct(private readonly PrepareGradeMessages $prepareMessages) {}

    /**
     * @param  array<int|string, string|int|float|null>  $scores  Student id => score.
     * @return int How many grade messages are newly ready to send.
     */
    public function handle(Exam $exam, array $scores, bool $notify = true): int
    {
        return DB::transaction(function () use ($exam, $scores, $notify): int {
            $grades = Grade::query()->where('exam_id', $exam->id)->get()->keyBy('student_id');

            foreach ($scores as $studentId => $score) {
                $studentId = (int) $studentId;
                $grade = $grades->get($studentId);

                if ($score === null || $score === '') {
                    $grade?->delete();

                    continue;
                }

                $grade ??= new Grade(['exam_id' => $exam->id, 'student_id' => $studentId]);
                $grade->organization_id = $exam->organization_id;
                $grade->score = number_format((float) $score, 2, '.', '');
                $grade->save();
            }

            return $this->prepareMessages->handle($exam, $notify);
        });
    }
}
