<?php

use App\Models\Group;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function editedStudentPayload(array $overrides = []): array
{
    return [
        'name' => 'Omar Ali',
        'notes' => 'Needs extra practice',
        'guardians' => [
            ['name' => 'Ali Hassan', 'phone' => '01012345678', 'relation' => 'الأب'],
        ],
        'primary_guardian' => 0,
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->student = Student::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Old name']);
});

test('the edit page shows the student with guardians and the primary first', function () {
    $father = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => '+201012345678']);
    $mother = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => '+201112345678']);
    $this->student->guardians()->attach([
        $father->id => ['is_primary' => false],
        $mother->id => ['is_primary' => true],
    ]);

    $this->get(route('students.edit', $this->student))
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Edit')
            ->where('student.guardians.0.phone', '01112345678')
            ->where('student.guardians.0.is_primary', true)
            ->where('student.guardians.1.phone', '01012345678'));
});

test('the student data and guardians are updated', function () {
    $this->put(route('students.update', $this->student), editedStudentPayload())
        ->assertRedirect(route('students.index'))
        ->assertSessionHasNoErrors();

    $student = $this->student->fresh()->load('guardians');

    expect($student->name)->toBe('Omar Ali')
        ->and($student->notes)->toBe('Needs extra practice')
        ->and($student->guardians)->toHaveCount(1)
        ->and($student->guardians->first()->phone)->toBe('+201012345678');
});

test('a removed guardian is unlinked but the record is kept', function () {
    $other = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => '+201512345678']);
    $this->student->guardians()->attach($other->id, ['is_primary' => true]);

    $this->put(route('students.update', $this->student), editedStudentPayload())->assertSessionHasNoErrors();

    expect($this->student->guardians()->pluck('guardians.id')->all())->not->toContain($other->id)
        ->and(Guardian::whereKey($other->id)->exists())->toBeTrue();
});

test('the primary guardian can be changed', function () {
    $this->put(route('students.update', $this->student), editedStudentPayload([
        'guardians' => [
            ['name' => 'Ali', 'phone' => '01012345678'],
            ['name' => 'Mona', 'phone' => '01112345678'],
        ],
        'primary_guardian' => 0,
    ]));
    $this->put(route('students.update', $this->student), editedStudentPayload([
        'guardians' => [
            ['name' => 'Ali', 'phone' => '01012345678'],
            ['name' => 'Mona', 'phone' => '01112345678'],
        ],
        'primary_guardian' => 1,
    ]))->assertSessionHasNoErrors();

    $primary = $this->student->guardians()->wherePivot('is_primary', true)->pluck('phone')->all();

    expect($primary)->toBe(['+201112345678']);
});

test('updating does not enroll the student', function () {
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->put(route('students.update', $this->student), editedStudentPayload(['group_id' => $group->id]))
        ->assertSessionHasNoErrors();

    expect($this->student->enrollments()->count())->toBe(0);
});

test('a student of another organization cannot be opened or changed', function () {
    $foreign = Student::factory()->create();

    $this->get(route('students.edit', $foreign))->assertNotFound();
    $this->put(route('students.update', $foreign), editedStudentPayload())->assertNotFound();
    $this->patch(route('students.status', $foreign))->assertNotFound();
});

test('changing the name of an existing guardian asks before saving', function () {
    $guardian = Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Ali Hassan',
        'phone' => '+201012345678',
    ]);
    $this->student->guardians()->attach($guardian->id, ['is_primary' => true]);

    $payload = editedStudentPayload(['guardians' => [['name' => 'Ali H.', 'phone' => '01012345678']]]);

    $this->put(route('students.update', $this->student), $payload)->assertSessionHasErrors('guardian_name_conflict');
    expect($guardian->fresh()->name)->toBe('Ali Hassan');

    $this->put(route('students.update', $this->student), [...$payload, 'guardian_name_conflict' => 'rename'])
        ->assertSessionHasNoErrors();
    expect($guardian->fresh()->name)->toBe('Ali H.');
});
