<?php

use App\Enums\AttendanceStatus;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math', 'fee_amount' => 20000]);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function groupPageSession(Group $group, int $daysFromToday, array $attributes = []): ClassSession
{
    return $group->classSessions()->create([
        'date' => today()->addDays($daysFromToday)->toDateString(),
        'start_time' => '16:00:00',
        'end_time' => '17:00:00',
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $enrollment
 */
function groupPageStudent(User $owner, Group $group, string $name, array $enrollment = [], StudentStatus $status = StudentStatus::ACTIVE): Student
{
    $student = Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name, 'status' => $status]);
    Enrollment::create([
        'student_id' => $student->id,
        'group_id' => $group->id,
        'started_at' => today()->subMonth()->toDateString(),
        ...$enrollment,
    ]);

    return $student;
}

test('the page shows the group details', function () {
    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Show')
            ->where('group.id', $this->group->id)
            ->where('group.name', 'Math')
            ->where('group.fee_amount', 200)
            ->has('group.schedules')
            ->where('filters.status', 'all'));
});

test('every session of the group is listed in every status, newest first', function () {
    groupPageSession($this->group, -7, ['status' => SessionStatus::HELD]);
    groupPageSession($this->group, -3, ['status' => SessionStatus::CANCELLED]);
    groupPageSession($this->group, 0, ['status' => SessionStatus::MOVED]);
    groupPageSession($this->group, 4);

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sessions.data', 4)
            ->where('sessions.data.0.status', 'scheduled')
            ->where('sessions.data.1.status', 'moved')
            ->where('sessions.data.2.status', 'cancelled')
            ->where('sessions.data.3.status', 'held')
            ->where('sessionCounts', ['held' => 1, 'cancelled' => 1, 'moved' => 1, 'scheduled' => 1]));
});

test('sessions can be filtered by status and an unknown status shows all of them', function () {
    groupPageSession($this->group, -7, ['status' => SessionStatus::HELD]);
    groupPageSession($this->group, -3, ['status' => SessionStatus::CANCELLED]);
    groupPageSession($this->group, 4);

    $this->get(route('groups.show', [$this->group, 'status' => 'cancelled']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sessions.data', 1)
            ->where('sessions.data.0.status', 'cancelled')
            ->where('filters.status', 'cancelled')
            ->where('sessionCounts.held', 1));

    $this->get(route('groups.show', [$this->group, 'status' => 'nonsense']))
        ->assertInertia(fn (Assert $page) => $page->has('sessions.data', 3)->where('filters.status', 'all'));
});

test('sessions of other groups are not listed', function () {
    groupPageSession($this->group, 1);
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    groupPageSession($other, 1);

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page->has('sessions.data', 1)->where('sessionCounts', ['scheduled' => 1]));
});

test('sessions are paginated', function () {
    foreach (range(1, 17) as $day) {
        groupPageSession($this->group, $day);
    }

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sessions.data', 15)
            ->where('sessions.meta.last_page', 2)
            ->where('sessions.meta.total', 17));

    $this->get(route('groups.show', [$this->group, 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('sessions.data', 2));
});

test('each session carries its attendance counts and whether attendance can be taken', function () {
    $held = groupPageSession($this->group, -2, ['status' => SessionStatus::HELD]);
    groupPageSession($this->group, -1, ['status' => SessionStatus::CANCELLED]);
    groupPageSession($this->group, 5);
    $a = groupPageStudent($this->owner, $this->group, 'A');
    $b = groupPageStudent($this->owner, $this->group, 'B');
    $c = groupPageStudent($this->owner, $this->group, 'C');
    Attendance::create(['class_session_id' => $held->id, 'student_id' => $a->id, 'status' => AttendanceStatus::PRESENT]);
    Attendance::create(['class_session_id' => $held->id, 'student_id' => $b->id, 'status' => AttendanceStatus::ABSENT]);
    Attendance::create(['class_session_id' => $held->id, 'student_id' => $c->id, 'status' => AttendanceStatus::LATE]);

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sessions.data.0.can_mark', false)
            ->where('sessions.data.1.can_mark', false)
            ->where('sessions.data.2.id', $held->id)
            ->where('sessions.data.2.can_mark', true)
            ->where('sessions.data.2.present_count', 1)
            ->where('sessions.data.2.absent_count', 1)
            ->where('sessions.data.2.late_count', 1));
});

test('a postponed session shows the date of its makeup and the makeup is marked', function () {
    $moved = groupPageSession($this->group, -5, ['status' => SessionStatus::MOVED]);
    groupPageSession($this->group, 2, ['source' => SessionSource::MAKEUP, 'rescheduled_from_id' => $moved->id]);

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sessions.data.0.source', 'makeup')
            ->where('sessions.data.0.makeup_date', null)
            ->where('sessions.data.1.status', 'moved')
            ->where('sessions.data.1.makeup_date', today()->addDays(2)->toDateString()));
});

test('only current students are listed, by name, with their special price', function () {
    groupPageStudent($this->owner, $this->group, 'Zaki');
    groupPageStudent($this->owner, $this->group, 'Amr', ['custom_fee' => 15050]);
    groupPageStudent($this->owner, $this->group, 'Mona', ['custom_fee' => 0], StudentStatus::INACTIVE);
    groupPageStudent($this->owner, $this->group, 'Left', ['ended_at' => today()->subDay()->toDateString()]);
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    groupPageStudent($this->owner, $other, 'Elsewhere');

    $this->get(route('groups.show', $this->group))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students', 3)
            ->where('students.0.name', 'Amr')
            ->where('students.0.custom_fee', 150.5)
            ->where('students.1.name', 'Mona')
            ->where('students.1.status', 'inactive')
            ->where('students.1.custom_fee', 0)
            ->where('students.2.name', 'Zaki')
            ->where('students.2.custom_fee', null)
            ->where('students.2.started_at', today()->subMonth()->toDateString()));
});

test('a cancelled session opens on the attendance page as read only', function () {
    $cancelled = groupPageSession($this->group, -1, ['status' => SessionStatus::CANCELLED]);

    $this->get(route('sessions.show', $cancelled))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('sessions/Show')->where('session.can_mark', false));
});

test('a group of another organization is not found', function () {
    $foreign = Group::factory()->create();

    $this->get(route('groups.show', $foreign))->assertNotFound();
});

test('guests are sent to login', function () {
    auth()->logout();

    $this->get(route('groups.show', $this->group))->assertRedirect(route('login'));
});
