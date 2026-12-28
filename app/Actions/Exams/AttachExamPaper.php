<?php

namespace App\Actions\Exams;

use App\Models\Exam;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Attaches a PDF to an exam, replacing the one it had. The file is kept on the private disk under a random
 * name; the name the teacher gave it is stored only to show it.
 */
class AttachExamPaper
{
    private const int NAME_LENGTH = 120;

    public function handle(Exam $exam, string $path, string $originalName): Exam
    {
        $disk = Storage::disk(Exam::PAPER_DISK);

        $stored = $disk->putFileAs('exam-papers/'.$exam->organization_id, $path, Str::random(40).'.pdf');

        if ($stored === false) {
            throw new RuntimeException('The exam PDF could not be stored.');
        }

        $previous = $exam->paper_path;

        $exam->paper_path = $stored;
        $exam->paper_name = $this->displayName($originalName);
        $exam->paper_size = $disk->size($stored);
        $exam->save();

        if ($previous !== null) {
            $disk->delete($previous);
        }

        return $exam;
    }

    private function displayName(string $name): string
    {
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', basename(str_replace('\\', '/', $name))));

        return $name === '' ? 'exam.pdf' : Str::limit($name, self::NAME_LENGTH, '');
    }
}
