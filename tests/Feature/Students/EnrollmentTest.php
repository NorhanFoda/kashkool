<?php

use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->student = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'fee_amount' => 20000]);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function enrollmentOf(Student $student, Group $group, array $attributes = []): Enrollment
{
    return Enrollment::create([
        'student_id' => $student->id,
        'group_id' => $group->id,
        'started_at' => today()->subMonth()->toDateString(),
        ...$attributes,
    ]);
}

test('a student is added to a group from today', function () {
    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id, 'custom_fee' => '150.50'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $enrollment = Enrollment::firstOrFail();

    expect($enrollment->group_id)->toBe($this->group->id)
        ->and($enrollment->started_at->toDateString())->toBe(today()->toDateString())
        ->and($enrollment->ended_at)->toBeNull()
        ->and($enrollment->custom_fee)->toBe(15050);
});

test('an empty fee uses the group fee and zero is an exemption', function () {
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id]);
    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $other->id, 'custom_fee' => '0']);

    expect(Enrollment::where('group_id', $this->group->id)->firstOrFail()->custom_fee)->toBeNull()
        ->and(Enrollment::where('group_id', $other->id)->firstOrFail()->custom_fee)->toBe(0);
});

test('a student cannot be added twice to the same group', function () {
    enrollmentOf($this->student, $this->group);

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id])->assertRedirect();

    expect(Enrollment::count())->toBe(1);
});

test('a group of another organization or a missing group is rejected', function () {
    $foreign = Group::factory()->create();

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $foreign->id])->assertSessionHasErrors('group_id');
    $this->post(route('students.enrollments.store', $this->student), [])->assertSessionHasErrors('group_id');
    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id, 'custom_fee' => -5])->assertSessionHasErrors('custom_fee');

    expect(Enrollment::count())->toBe(0);
});

test('a student who left can join the group again as a new enrollment', function () {
    $old = enrollmentOf($this->student, $this->group, ['ended_at' => today()->subWeek()->toDateString()]);

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id])->assertSessionHasNoErrors();

    expect(Enrollment::count())->toBe(2)
        ->and($old->fresh()->ended_at)->not->toBeNull()
        ->and($this->student->activeEnrollments()->count())->toBe(1);
});

test('joining again on the day the student left reopens that enrollment', function () {
    $enrollment = enrollmentOf($this->student, $this->group, ['started_at' => today()->toDateString(), 'ended_at' => today()->toDateString(), 'custom_fee' => 5000]);

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id, 'custom_fee' => '70'])
        ->assertSessionHasNoErrors();

    expect(Enrollment::count())->toBe(1)
        ->and($enrollment->fresh()->ended_at)->toBeNull()
        ->and($enrollment->fresh()->custom_fee)->toBe(7000);
});

test('ending an enrollment keeps the record and removes the group from the current list', function () {
    $enrollment = enrollmentOf($this->student, $this->group);

    $this->delete(route('students.enrollments.destroy', [$this->student, $enrollment]))->assertRedirect();

    expect(Enrollment::count())->toBe(1)
        ->and($enrollment->fresh()->ended_at->toDateString())->toBe(today()->toDateString())
        ->and($this->student->activeGroups()->count())->toBe(0);
});

test('ending an enrollment twice does nothing the second time', function () {
    $enrollment = enrollmentOf($this->student, $this->group, ['ended_at' => today()->subDays(3)->toDateString()]);

    $this->delete(route('students.enrollments.destroy', [$this->student, $enrollment]))->assertRedirect();

    expect($enrollment->fresh()->ended_at->toDateString())->toBe(today()->subDays(3)->toDateString());
});

test('the special price of a current enrollment can be changed, cleared or set to zero', function () {
    $enrollment = enrollmentOf($this->student, $this->group, ['custom_fee' => 1000]);
    $url = route('students.enrollments.update', [$this->student, $enrollment]);

    $this->patch($url, ['custom_fee' => '99.99'])->assertSessionHasNoErrors();
    expect($enrollment->fresh()->custom_fee)->toBe(9999);

    $this->patch($url, ['custom_fee' => '0']);
    expect($enrollment->fresh()->custom_fee)->toBe(0);

    $this->patch($url, ['custom_fee' => null]);
    expect($enrollment->fresh()->custom_fee)->toBeNull();

    $this->patch($url, ['custom_fee' => 'abc'])->assertSessionHasErrors('custom_fee');
});

test('the price of an ended enrollment cannot be changed', function () {
    $enrollment = enrollmentOf($this->student, $this->group, ['custom_fee' => 1000, 'ended_at' => today()->subDay()->toDateString()]);

    $this->patch(route('students.enrollments.update', [$this->student, $enrollment]), ['custom_fee' => '50']);

    expect($enrollment->fresh()->custom_fee)->toBe(1000);
});

test('an enrollment of another student is not found', function () {
    $other = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $enrollment = enrollmentOf($other, $this->group);

    $this->delete(route('students.enrollments.destroy', [$this->student, $enrollment]))->assertNotFound();
    $this->patch(route('students.enrollments.update', [$this->student, $enrollment]), ['custom_fee' => '5'])->assertNotFound();

    expect($enrollment->fresh()->ended_at)->toBeNull();
});

test('a student of another organization is not found', function () {
    $foreign = Student::factory()->create();

    $this->post(route('students.enrollments.store', $foreign), ['group_id' => $this->group->id])->assertNotFound();
});

test('guests cannot change enrollments', function () {
    auth()->logout();

    $this->post(route('students.enrollments.store', $this->student), ['group_id' => $this->group->id])->assertRedirect(route('login'));
});

test('the edit page shows the current enrollments and the groups to choose from', function () {
    enrollmentOf($this->student, $this->group, ['custom_fee' => 0]);
    Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Arabic']);
    $ended = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Old']);
    enrollmentOf($this->student, $ended, ['ended_at' => today()->subDay()->toDateString()]);

    $this->get(route('students.edit', $this->student))
        ->assertInertia(fn (Assert $page) => $page
            ->component('students/Edit')
            ->has('student.enrollments', 1)
            ->where('student.enrollments.0.group_id', $this->group->id)
            ->where('student.enrollments.0.custom_fee', 0)
            ->where('student.enrollments.0.group_fee', 200)
            ->has('groups', 3));
});

test('a student enrolled while being added gets the same enrollment', function () {
    $this->post(route('students.store'), [
        'name' => 'New',
        'guardians' => [['name' => 'G', 'phone' => '01012345678']],
        'primary_guardian' => 0,
        'group_id' => $this->group->id,
        'custom_fee' => '10',
    ])->assertSessionHasNoErrors();

    $enrollment = Enrollment::firstOrFail();

    expect($enrollment->custom_fee)->toBe(1000)->and($enrollment->started_at->toDateString())->toBe(today()->toDateString());
});
