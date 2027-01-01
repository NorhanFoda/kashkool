<?php

namespace App\Actions\Students;

use App\Actions\Subscriptions\EnsureWithinPlanLimit;
use App\Enums\PlanLimit;
use App\Enums\StudentStatus;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a student together with their guardians. A new student needs a free place in the plan's limit.
 *
 * A guardian is one record per organization and phone, so a phone that already exists is reused
 * (siblings, or a parent who has another child here); when the typed name differs, the request has
 * already asked the teacher to keep the registered name or rename it. Guardians removed from a student are only
 * unlinked, never deleted, because they may belong to other students or have a message history.
 */
class SaveStudent
{
    public function __construct(
        private readonly EnrollStudent $enrollStudent,
        private readonly EnsureWithinPlanLimit $ensureWithinLimit,
    ) {}

    /**
     * @param  array<string, mixed>  $data  The validated StudentRequest data.
     */
    public function handle(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $isNew = ! $student->exists;

            if ($isNew) {
                $this->ensureWithinLimit->handle(PlanLimit::STUDENTS);
                $student->status = StudentStatus::ACTIVE;
            }

            $student->fill(['name' => (string) $data['name'], 'notes' => $data['notes'] ?? null])->save();
            $student->guardians()->sync($this->guardianLinks($data));

            // A group chosen in the add form enrolls the student; later changes go through the enrollment screen.
            if ($isNew && ! empty($data['group_id'])) {
                $this->enrollStudent->handle($student, (int) $data['group_id'], $data['custom_fee'] ?? null);
            }

            return $student;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{is_primary: bool}>
     */
    private function guardianLinks(array $data): array
    {
        /** @var array<int, array{name: string, phone: string, relation?: string|null}> $guardians */
        $guardians = $data['guardians'];
        $links = [];

        foreach ($guardians as $position => $row) {
            $guardian = Guardian::query()->firstOrCreate(
                ['phone' => Guardian::toE164($row['phone'])],
                ['name' => $row['name'], 'relation' => $row['relation'] ?? null],
            );

            // The teacher already chose in the form: keep the registered name, or rename the shared record.
            if (! $guardian->wasRecentlyCreated && ($data['guardian_name_conflict'] ?? null) === 'rename') {
                $guardian->update(['name' => $row['name']]);
            }

            $links[$guardian->id] = ['is_primary' => (string) $position === (string) $data['primary_guardian']];
        }

        return $links;
    }
}
