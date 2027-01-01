<?php

use App\Actions\Groups\GenerateSessions;
use App\Actions\Payments\GenerateMonthlyCharges;
use App\Enums\AttendanceStatus;
use App\Enums\GroupStatus;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday 2027-01-02. The group meets every Saturday until 2027-03-01.
    $this->travelTo('2027-01-02 10:00:00');

    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);

    $this->group = Group::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'starts_on' => '2027-01-02',
        'term_months' => 2,
    ]);
    $this->group->schedules()->create(['weekday' => 6, 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    app(GenerateSessions::class)->handle($this->group);
});

function statusStudent(): Student
{
    return Student::factory()->create(['organization_id' => test()->owner->organization_id]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function statusSession(string $date, array $attributes = []): ClassSession
{
    return test()->group->classSessions()->create([
        'date' => $date,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
        'status' => SessionStatus::SCHEDULED,
        ...$attributes,
    ]);
}

test('a new group is active', function () {
    expect($this->group->refresh()->status)->toBe(GroupStatus::ACTIVE);
});

test('stopping a group removes its coming sessions and turning it on prepares them again', function () {
    $before = ClassSession::query()->count();

    $this->patch(route('groups.status', $this->group))->assertRedirect()->assertSessionHasNoErrors();

    expect($before)->toBeGreaterThan(0)
        ->and($this->group->refresh()->status)->toBe(GroupStatus::INACTIVE)
        ->and(ClassSession::query()->count())->toBe(0);

    $this->patch(route('groups.status', $this->group))->assertSessionHasNoErrors();

    expect($this->group->refresh()->status)->toBe(GroupStatus::ACTIVE)
        ->and(ClassSession::query()->count())->toBe($before);
});

test('past sessions and sessions with attendance are kept', function () {
    $past = statusSession('2026-12-26');
    $marked = statusSession('2027-01-02');
    Attendance::create(['class_session_id' => $marked->id, 'student_id' => statusStudent()->id, 'status' => AttendanceStatus::PRESENT]);

    $this->patch(route('groups.status', $this->group));

    expect(ClassSession::query()->pluck('id')->sort()->values()->all())->toBe([$past->id, $marked->id]);
});

test('coming sessions added by hand are cancelled, not deleted', function () {
    $extra = statusSession('2027-01-08', ['source' => SessionSource::EXTRA]);

    $this->patch(route('groups.status', $this->group));

    expect($extra->refresh()->status)->toBe(SessionStatus::CANCELLED);
});

test('editing a stopped group prepares no sessions', function () {
    $this->patch(route('groups.status', $this->group));

    $this->put(route('groups.update', $this->group), [
        'name' => 'Renamed',
        'subject' => 'Math',
        'level' => 'Grade 5',
        'fee_type' => 'monthly',
        'fee_amount' => '200',
        'due_day' => 5,
        'starts_on' => '2027-01-02',
        'term_months' => 3,
        'schedules' => [['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:00']],
    ])->assertSessionHasNoErrors();

    expect($this->group->refresh()->name)->toBe('Renamed')
        ->and($this->group->status)->toBe(GroupStatus::INACTIVE)
        ->and(ClassSession::query()->count())->toBe(0);
});

test('no session is added by hand to a stopped group', function () {
    $this->group->forceFill(['status' => GroupStatus::INACTIVE])->save();

    $this->post(route('groups.sessions.store', $this->group), ['date' => '2027-01-08', 'start_time' => '10:00', 'end_time' => '11:00'])
        ->assertSessionHasErrors(['date' => __('groups.inactive')]);
});

test('a stopped group gets no monthly fee', function () {
    Enrollment::create(['student_id' => statusStudent()->id, 'group_id' => $this->group->id, 'started_at' => '2026-12-01']);
    $this->group->forceFill(['status' => GroupStatus::INACTIVE])->save();

    app(GenerateMonthlyCharges::class)->handle();
    expect(Charge::query()->count())->toBe(0);

    $this->group->forceFill(['status' => GroupStatus::ACTIVE])->save();

    app(GenerateMonthlyCharges::class)->handle();
    expect(Charge::query()->count())->toBe(1);
});

test('a student is not added to a stopped group', function () {
    $student = statusStudent();
    $this->group->forceFill(['status' => GroupStatus::INACTIVE])->save();

    $this->post(route('students.enrollments.store', $student), ['group_id' => $this->group->id])
        ->assertSessionHasErrors(['group_id' => __('groups.inactive')]);

    $this->get(route('students.create'))->assertInertia(fn (Assert $page) => $page->has('groups', 0));
});

test('the groups list shows the status', function () {
    $this->group->forceFill(['status' => GroupStatus::INACTIVE])->save();

    $this->get(route('groups.index'))->assertInertia(fn (Assert $page) => $page
        ->where('groups.0.status', 'inactive')
        ->where('usage.used', 0));
});

test('a group of another center cannot be switched', function () {
    $other = Group::factory()->create();

    $this->patch(route('groups.status', $other))->assertNotFound();

    expect(Group::withoutGlobalScopes()->findOrFail($other->id)->status)->toBe(GroupStatus::ACTIVE);
});
