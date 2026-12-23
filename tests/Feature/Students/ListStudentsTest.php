<?php

use App\Enums\StudentStatus;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Queries\Students\ListStudentsQuery;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

function studentIn(User $owner, string $name, StudentStatus $status = StudentStatus::ACTIVE): Student
{
    return Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name, 'status' => $status]);
}

test('the list shows only active students of the organization by default', function () {
    studentIn($this->owner, 'Active');
    studentIn($this->owner, 'Stopped', StudentStatus::INACTIVE);
    Student::factory()->create(['name' => 'Foreign']);

    $this->get(route('students.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Index')
            ->has('students.data', 1)
            ->where('students.data.0.name', 'Active'));
});

test('the status filter can show inactive or all students', function () {
    studentIn($this->owner, 'Active');
    studentIn($this->owner, 'Stopped', StudentStatus::INACTIVE);

    $this->get(route('students.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page->has('students.data', 1)->where('students.data.0.name', 'Stopped'));
    $this->get(route('students.index', ['status' => 'all']))
        ->assertInertia(fn (Assert $page) => $page->has('students.data', 2));
});

test('search matches the student name, the guardian name and the guardian phone', function () {
    $omar = studentIn($this->owner, 'Omar');
    studentIn($this->owner, 'Salma');
    $guardian = Guardian::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Hassan',
        'phone' => '+201012345678',
    ]);
    $omar->guardians()->attach($guardian->id, ['is_primary' => true]);

    foreach (['Omar', 'Hassan', '0101234'] as $term) {
        $this->get(route('students.index', ['q' => $term]))
            ->assertInertia(fn (Assert $page) => $page->has('students.data', 1)->where('students.data.0.name', 'Omar'));
    }
});

test('the list shows the current groups only', function () {
    $student = studentIn($this->owner, 'Omar');
    $current = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $left = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Arabic']);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $current->id, 'started_at' => '2026-12-01']);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $left->id, 'started_at' => '2026-11-01', 'ended_at' => '2026-11-30']);

    $this->get(route('students.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data.0.groups', 1)
            ->where('students.data.0.groups.0.name', 'Math'));
});

test('the list is paginated', function () {
    Student::factory()->count(25)->create(['organization_id' => $this->owner->organization_id]);

    expect(app(ListStudentsQuery::class)()->total())->toBe(25)
        ->and(app(ListStudentsQuery::class)()->count())->toBe(20);
});

test('a student is deactivated and activated again without losing data', function () {
    $student = studentIn($this->owner, 'Omar');
    $guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id]);
    $student->guardians()->attach($guardian->id, ['is_primary' => true]);

    $this->patch(route('students.status', $student))->assertRedirect();
    expect($student->fresh()->status)->toBe(StudentStatus::INACTIVE);

    $this->patch(route('students.status', $student))->assertRedirect();
    expect($student->fresh()->status)->toBe(StudentStatus::ACTIVE)
        ->and($student->guardians()->count())->toBe(1);
});
