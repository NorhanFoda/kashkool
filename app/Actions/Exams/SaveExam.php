<?php

namespace App\Actions\Exams;

use App\Actions\Messages\PrepareGradeMessages;
use App\Models\Exam;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Creates an exam or changes its title, date and maximum score. The group of an exam never changes, because
 * its grades belong to the students of that group. Grade messages nobody has opened yet follow the new details.
 */
class SaveExam
{
    public function __construct(private readonly PrepareGradeMessages $prepareMessages) {}

    /**
     * @param  array<string, mixed>  $data  Validated data: group_id (create only), title, date, max_score.
     */
    public function handle(Exam $exam, array $data): Exam
    {
        return DB::transaction(function () use ($exam, $data): Exam {
            $existing = $exam->exists;

            $exam->fill($existing ? Arr::except($data, 'group_id') : $data)->save();

            if ($existing) {
                $this->prepareMessages->handle($exam, createMissing: false);
            }

            return $exam;
        });
    }
}
