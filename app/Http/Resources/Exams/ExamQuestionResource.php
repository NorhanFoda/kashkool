<?php

namespace App\Http\Resources\Exams;

use App\Models\ExamQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExamQuestion
 */
class ExamQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'question' => $this->question,
            'answer' => $this->answer,
            'points' => (float) $this->points,
        ];
    }
}
