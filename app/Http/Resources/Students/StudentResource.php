<?php

namespace App\Http\Resources\Students;

use App\Models\Group;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Student
 */
class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'notes' => $this->notes,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'guardians' => $this->whenLoaded('guardians', fn (): array => $this->guardians
                ->map(function (Guardian $guardian): array {
                    $pivot = $guardian->getRelation('pivot');

                    return [
                        'id' => $guardian->id,
                        'name' => $guardian->name,
                        'phone' => $guardian->localPhone(),
                        'relation' => $guardian->relation,
                        'is_primary' => $pivot instanceof GuardianStudent && $pivot->is_primary,
                    ];
                })
                ->sortByDesc('is_primary')
                ->values()
                ->all()),
            'enrollments' => $this->whenLoaded('activeEnrollments', fn (): array => EnrollmentResource::collection($this->activeEnrollments)->resolve()),
            'groups' => $this->whenLoaded('activeGroups', fn (): array => $this->activeGroups
                ->map(fn (Group $group): array => ['id' => $group->id, 'name' => $group->name])
                ->values()
                ->all()),
        ];
    }
}
