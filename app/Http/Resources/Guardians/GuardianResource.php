<?php

namespace App\Http\Resources\Guardians;

use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Guardian
 */
class GuardianResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->localPhone(),
            'relation' => $this->relation,
            'opted_out' => $this->hasOptedOut(),
            'students_count' => $this->whenCounted('students'),
            'students' => $this->whenLoaded('students', fn (): array => $this->students
                ->map(fn (Student $student): array => ['id' => $student->id, 'name' => $student->name])
                ->values()
                ->all()),
        ];
    }
}
