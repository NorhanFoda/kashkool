<?php

namespace App\Http\Resources\Exams;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A student on the grade list of an exam. The score is in the exam's own scale (for example out of 20).
 *
 * @mixin Student
 */
class ExamStudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'score' => $this->score === null ? null : (float) $this->score,
            'was_absent' => (bool) $this->was_absent,
        ];
    }
}
