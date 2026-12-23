<?php

namespace App\Actions\Students;

use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a student together with their guardians.
 *
 * A guardian is one record per organization and phone, so a phone that already exists is reused
 * (siblings, or a parent who has another child here); when the typed name differs, the request has
 * already asked the teacher to keep the registered name or rename it. Guardians removed from a student are only
 * unlinked, never deleted, because they may belong to other students or have a message history.
 */
class SaveStudent
{
    /**
     * @param  array<string, mixed>  $data  The validated StudentRequest data.
     */
    public function handle(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $isNew = ! $student->exists;

            if ($isNew) {
                $student->status = StudentStatus::ACTIVE;
            }

            $student->fill(['name' => (string) $data['name'], 'notes' => $data['notes'] ?? null])->save();
            $student->guardians()->sync($this->guardianLinks($data));

            // Enrollment is chosen only when the student is added; changing it later is a separate screen.
            if ($isNew && ! empty($data['group_id'])) {
                Enrollment::create([
                    'student_id' => $student->id,
                    'group_id' => (int) $data['group_id'],
                    'started_at' => Date::today()->toDateString(),
                    'custom_fee' => $this->customFee($data['custom_fee'] ?? null),
                ]);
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

    /**
     * The fee is entered in pounds and stored in piasters; empty means the group fee, 0 an exemption.
     */
    private function customFee(int|float|string|null $fee): ?int
    {
        if ($fee === null || $fee === '') {
            return null;
        }

        return (int) round((float) $fee * 100);
    }
}
