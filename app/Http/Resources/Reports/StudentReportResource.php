<?php

namespace App\Http\Resources\Reports;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Student
 */
class StudentReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $figures = $this->figures;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'present' => $figures['present'],
            'late' => $figures['late'],
            'absent' => $figures['absent'],
            'paid' => $figures['paid'] / 100,
            'balance' => $figures['balance'] / 100,
            'grades' => $figures['grades'],
            'messages' => $figures['messages'],
            'guardians_count' => $this->guardians_count,
        ];
    }
}
