<?php

use App\Enums\AttendanceStatus;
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
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
});

function sessionOn(Group $group, string $date, string $start = '16:00:00', string $end = '17:00:00'): ClassSession
{
    return $group->classSessions()->create(['date' => $date, 'start_time' => $start, 'end_time' => $end]);
}

function foreignPageSession(): ClassSession
{
    $group = Group::factory()->create();
    $session = new ClassSession(['group_id' => $group->id, 'date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00']);
    $session->organization_id = $group->organization_id;
    $session->save();

    return $session;
}

function enroll(User $owner, Group $group, string $name): Student
{
    $student = Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $group->id, 'started_at' => today()->subMonth()->toDateString()]);

    return $student;
}

test('the sessions page shows today by default with attendance counts', function () {
    $session = sessionOn($this->group, today()->toDateString());
    sessionOn($this->group, today()->addDay()->toDateString());
    $a = enroll($this->owner, $this->group, 'A');
    $b = enroll($this->owner, $this->group, 'B');
    Attendance::create(['class_session_id' => $session->id, 'student_id' => $a->id, 'status' => AttendanceStatus::PRESENT]);
    Attendance::create(['class_session_id' => $session->id, 'student_id' => $b->id, 'status' => AttendanceStatus::LATE]);

    $this->get(route('sessions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sessions/Index')
            ->where('isToday', true)
            ->has('sessions', 1)
            ->where('sessions.0.group_name', 'Math')
            ->where('sessions.0.present_count', 1)
            ->where('sessions.0.late_count', 1)
            ->where('sessions.0.absent_count', 0)
            ->where('sessions.0.can_mark', true));
});

test('the sessions page can show another day', function () {
    sessionOn($this->group, today()->addDay()->toDateString());

    $this->get(route('sessions.index', ['date' => today()->addDay()->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sessions', 1)
            ->where('isToday', false)
            ->where('sessions.0.can_mark', false)
            ->where('previousDate', today()->toDateString()));
});

test('an invalid date is rejected', function () {
    $this->get(route('sessions.index', ['date' => 'tomorrow']))->assertSessionHasErrors('date');
});

test('the sessions page only shows sessions of the organization', function () {
    foreignPageSession();

    $this->get(route('sessions.index'))->assertInertia(fn (Assert $page) => $page->has('sessions', 0));
});

test('the attendance page lists the roster with each status', function () {
    $session = sessionOn($this->group, today()->toDateString());
    $present = enroll($this->owner, $this->group, 'Alaa');
    enroll($this->owner, $this->group, 'Basma');
    Attendance::create(['class_session_id' => $session->id, 'student_id' => $present->id, 'status' => AttendanceStatus::PRESENT]);
    $otherSession = sessionOn($this->group, today()->subDay()->toDateString());
    Attendance::create(['class_session_id' => $otherSession->id, 'student_id' => $present->id, 'status' => AttendanceStatus::ABSENT]);

    $this->get(route('sessions.show', $session))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sessions/Show')
            ->where('session.group_name', 'Math')
            ->where('session.can_mark', true)
            ->has('students', 2)
            ->where('students.0.name', 'Alaa')
            ->where('students.0.status', 'present')
            ->where('students.1.name', 'Basma')
            ->where('students.1.status', null));
});

test('a future session is shown but locked', function () {
    $session = sessionOn($this->group, today()->addDay()->toDateString());

    $this->get(route('sessions.show', $session))
        ->assertInertia(fn (Assert $page) => $page->where('session.can_mark', false));
});

test('a session of another organization is not found', function () {
    $foreign = foreignPageSession();

    $this->get(route('sessions.show', $foreign))->assertNotFound();
});

test('guests cannot open the sessions pages', function () {
    auth()->logout();

    $this->get(route('sessions.index'))->assertRedirect(route('login'));
});
