<?php

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Student;

// Shared by the exam tests. Loaded with require_once so each test file works on its own.

/**
 * A student enrolled in the group from a year ago, with one guardian unless told otherwise.
 *
 * @param  array<string, mixed>  $attributes
 */
function examsTestStudent(Group $group, string $name, array $attributes = [], int $guardians = 1): Student
{
    $organizationId = $group->organization_id;
    $student = Student::factory()->create(['organization_id' => $organizationId, 'name' => $name, ...$attributes]);

    foreach (range(1, $guardians) as $number) {
        $student->guardians()->attach(
            Guardian::factory()->create(['organization_id' => $organizationId, 'phone' => Guardian::toE164('010'.fake()->unique()->numerify('########'))])->id,
            ['is_primary' => $number === 1],
        );
    }

    $enrollment = new Enrollment(['student_id' => $student->id, 'group_id' => $group->id, 'started_at' => today()->subYear()]);
    $enrollment->organization_id = $organizationId;
    $enrollment->save();

    return $student;
}

function examsTestExam(Group $group, array $attributes = []): Exam
{
    return Exam::factory()->create(['organization_id' => $group->organization_id, 'group_id' => $group->id, ...$attributes]);
}

function examsTestGrade(Exam $exam, Student $student, float $score): Grade
{
    return Grade::query()->create(['exam_id' => $exam->id, 'student_id' => $student->id, 'score' => $score]);
}
