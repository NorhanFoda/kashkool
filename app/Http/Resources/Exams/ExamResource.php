<?php

namespace App\Http\Resources\Exams;

use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Exam
 */
class ExamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date->toDateString(),
            'max_score' => $this->max_score,
            'group_id' => $this->group_id,
            'group_name' => $this->whenLoaded('group', fn (): string => $this->group->name),
            'graded_count' => $this->whenCounted('grades'),
            'center_name' => $this->whenLoaded('organization', fn (): string => $this->organization->name),
            'has_paper' => $this->paper_path !== null,
            'paper_name' => $this->paper_name,
            'paper_size' => $this->paper_size,
        ];
    }
}
