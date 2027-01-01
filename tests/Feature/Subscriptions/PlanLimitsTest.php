<?php

use App\Enums\GroupStatus;
use App\Enums\StudentStatus;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-02 10:00:00');

    $this->plan = Plan::factory()->default()->create(['name' => 'Basic', 'student_limit' => 2, 'group_limit' => 2]);
    $this->owner = User::factory()->create();
    $this->center = $this->owner->organization;
    $this->actingAs($this->owner);
});

/**
 * @return array<string, mixed>
 */
function limitStudentInput(string $name = 'New Student'): array
{
    return [
        'name' => $name,
        'notes' => null,
        'guardians' => [['name' => 'Ali Hassan', 'phone' => '01012345678', 'relation' => null]],
        'primary_guardian' => 0,
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function limitGroupInput(array $overrides = []): array
{
    return [
        'name' => 'New Group',
        'subject' => 'Math',
        'level' => 'Grade 5',
        'fee_type' => 'monthly',
        'fee_amount' => '200',
        'due_day' => 5,
        'starts_on' => '2027-01-02',
        'term_months' => 2,
        'schedules' => [['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:00']],
        ...$overrides,
    ];
}

function limitStudents(int $count, StudentStatus $status = StudentStatus::ACTIVE): void
{
    Student::factory()->count($count)->create(['organization_id' => test()->center->id, 'status' => $status]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function limitGroups(int $count, array $attributes = []): void
{
    Group::factory()->count($count)->create(['organization_id' => test()->center->id, ...$attributes]);
}

test('the last student the plan allows is added, the next one is blocked', function () {
    limitStudents(1);

    $this->post(route('students.store'), limitStudentInput('Last'))->assertSessionHasNoErrors();
    $this->post(route('students.store'), limitStudentInput('Extra'))->assertSessionHasErrors('plan_limit');

    expect(Student::query()->count())->toBe(2)
        ->and(Student::query()->where('name', 'Extra')->exists())->toBeFalse();
});

test('a blocked student leaves no guardian behind', function () {
    limitStudents(2);

    $this->post(route('students.store'), limitStudentInput())->assertSessionHasErrors('plan_limit');

    expect(Guardian::query()->count())->toBe(0);
});

test('the message names the plan and its limit', function () {
    limitStudents(2);

    $this->post(route('students.store'), limitStudentInput())
        ->assertSessionHasErrors(['plan_limit' => __('subscriptions.limit_reached.students', ['plan' => 'Basic', 'limit' => 2])]);
});

test('stopped students do not count', function () {
    limitStudents(1);
    limitStudents(5, StudentStatus::INACTIVE);

    $this->post(route('students.store'), limitStudentInput())->assertSessionHasNoErrors();
});

test('a stopped student cannot be turned on again when the plan is full', function () {
    limitStudents(2);
    $stopped = Student::factory()->create(['organization_id' => $this->center->id, 'status' => StudentStatus::INACTIVE]);

    $this->patch(route('students.status', $stopped))->assertSessionHasErrors('plan_limit');
    expect($stopped->refresh()->status)->toBe(StudentStatus::INACTIVE);

    // Stopping another student is always allowed and frees a place.
    $active = Student::query()->where('status', StudentStatus::ACTIVE)->firstOrFail();
    $this->patch(route('students.status', $active))->assertSessionHasNoErrors();
    $this->patch(route('students.status', $stopped))->assertSessionHasNoErrors();

    expect($stopped->refresh()->status)->toBe(StudentStatus::ACTIVE);
});

test('students are still edited when the center is over its limit', function () {
    limitStudents(4);
    $student = Student::query()->firstOrFail();

    $this->put(route('students.update', $student), limitStudentInput('Renamed'))->assertSessionHasNoErrors();

    expect($student->refresh()->name)->toBe('Renamed');
});

test('the last group the plan allows is added, the next one is blocked', function () {
    limitGroups(1);

    $this->post(route('groups.store'), limitGroupInput(['name' => 'Last']))->assertSessionHasNoErrors();
    $this->post(route('groups.store'), limitGroupInput(['name' => 'Extra']))
        ->assertSessionHasErrors(['plan_limit' => __('subscriptions.limit_reached.groups', ['plan' => 'Basic', 'limit' => 2])]);

    expect(Group::query()->count())->toBe(2);
});

test('stopped groups do not count', function () {
    limitGroups(1);
    limitGroups(5, ['status' => GroupStatus::INACTIVE]);

    $this->post(route('groups.store'), limitGroupInput())->assertSessionHasNoErrors();
});

test('a stopped group cannot be turned on again when the plan is full', function () {
    limitGroups(2);
    $stopped = Group::factory()->create(['organization_id' => $this->center->id, 'status' => GroupStatus::INACTIVE]);

    $this->patch(route('groups.status', $stopped))->assertSessionHasErrors('plan_limit');
    expect($stopped->refresh()->status)->toBe(GroupStatus::INACTIVE);

    // Stopping another group is always allowed and frees a place.
    $active = Group::query()->where('status', GroupStatus::ACTIVE)->firstOrFail();
    $this->patch(route('groups.status', $active))->assertSessionHasNoErrors();
    $this->patch(route('groups.status', $stopped))->assertSessionHasNoErrors();

    expect($stopped->refresh()->status)->toBe(GroupStatus::ACTIVE)
        ->and($active->refresh()->status)->toBe(GroupStatus::INACTIVE);
});

test('a group is still edited when the center is over its limit', function () {
    limitGroups(4);
    $group = Group::query()->firstOrFail();

    $this->put(route('groups.update', $group), limitGroupInput(['name' => 'Renamed']))->assertSessionHasNoErrors();

    expect($group->refresh()->name)->toBe('Renamed');
});

test('an empty limit means unlimited', function () {
    $this->plan->update(['student_limit' => null, 'group_limit' => null]);
    limitStudents(60);
    limitGroups(20);

    $this->post(route('students.store'), limitStudentInput())->assertSessionHasNoErrors();
    $this->post(route('groups.store'), limitGroupInput())->assertSessionHasNoErrors();
});

test('moving to a bigger plan opens the limit at once', function () {
    limitStudents(2);
    $this->post(route('students.store'), limitStudentInput())->assertSessionHasErrors('plan_limit');

    Subscription::query()->where('organization_id', $this->center->id)->update(['ends_at' => '2027-01-02']);
    Subscription::factory()->between('2027-01-02', '2027-02-02')->create([
        'organization_id' => $this->center->id,
        'plan_id' => Plan::factory()->create(['student_limit' => 10])->id,
    ]);

    $this->post(route('students.store'), limitStudentInput())->assertSessionHasNoErrors();
});

test('students and groups of other centers do not count', function () {
    $other = Organization::factory()->create();
    Student::factory()->count(5)->create(['organization_id' => $other->id]);
    Group::factory()->count(5)->create(['organization_id' => $other->id]);

    $this->post(route('students.store'), limitStudentInput())->assertSessionHasNoErrors();
    $this->post(route('groups.store'), limitGroupInput())->assertSessionHasNoErrors();
});

test('an assistant is stopped by the same limit', function () {
    limitStudents(2);

    $this->actingAs(User::factory()->assistant()->create(['organization_id' => $this->center->id]))
        ->post(route('students.store'), limitStudentInput())
        ->assertSessionHasErrors('plan_limit');
});

test('the lists and the add forms show how much of the plan is used', function (string $route, int $used, bool $reached) {
    limitStudents(2);
    limitGroups(1);

    $this->get(route($route))->assertInertia(fn (Assert $page) => $page
        ->where('usage.plan_name', 'Basic')
        ->where('usage.used', $used)
        ->where('usage.limit', 2)
        ->where('usage.reached', $reached));
})->with([
    'students list' => ['students.index', 2, true],
    'student form' => ['students.create', 2, true],
    'groups list' => ['groups.index', 1, false],
    'group form' => ['groups.create', 1, false],
]);
