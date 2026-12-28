<?php

namespace App\Http\Requests\Exams;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * The PDF of an exam: a real PDF (checked by its content, not only its name) of 5 MB at most.
 */
class ExamPaperRequest extends FormRequest
{
    private const int MAX_KILOBYTES = 5120;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paper' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'paper' => __('exams.attributes.paper'),
        ];
    }

    public function paperPath(): string
    {
        return (string) $this->uploadedPaper()->getRealPath();
    }

    public function paperName(): string
    {
        return $this->uploadedPaper()->getClientOriginalName();
    }

    private function uploadedPaper(): UploadedFile
    {
        $file = $this->file('paper');

        assert($file instanceof UploadedFile);

        return $file;
    }
}
