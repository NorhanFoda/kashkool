<?php

namespace App\Actions\Exams;

use App\Models\Exam;
use Illuminate\Support\Facades\Storage;

/**
 * Removes the PDF attached to an exam: the file and its details.
 */
class RemoveExamPaper
{
    public function handle(Exam $exam): void
    {
        $path = $exam->paper_path;

        if ($path === null) {
            return;
        }

        $exam->paper_path = null;
        $exam->paper_name = null;
        $exam->paper_size = null;
        $exam->save();

        Storage::disk(Exam::PAPER_DISK)->delete($path);
    }
}
