<?php

namespace App\Queries\Exams;

use App\Models\Exam;
use Illuminate\Support\Facades\Storage;

/**
 * The path of the PDF attached to an exam, or null when there is none or the file is gone.
 */
final class ExamPaperFileQuery
{
    public function __invoke(Exam $exam): ?string
    {
        $path = $exam->paper_path;

        if ($path === null || ! Storage::disk(Exam::PAPER_DISK)->exists($path)) {
            return null;
        }

        return $path;
    }
}
