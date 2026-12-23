<?php

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->session = $this->group->classSessions()->create([
        'date' => today()->toDateString(),
        'start_time' => '16:00:00',
        'end_time' => '17:30:00',
    ]);
});

/**
 * @param  array<string, mixed>  $enrollment
 * @param  array<string, mixed>  $student
 */
function enrolledStudent(User $owner, Group $group, string $name = 'Omar', array $enrollment = [], array $student = []): Student
{
    $created = Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name, ...$student]);
    Enrollment::create([
        'student_id' => $created->id,
        'group_id' => $group->id,
        'started_at' => today()->subMonth()->toDateString(),
        ...$enrollment,
    ]);

    return $created;
}

/**
 * A session of another organization. Its organization is set explicitly, because a session created while
 * a user is signed in would otherwise be stamped with that user's organization.
 */
function foreignAttendanceSession(): ClassSession
{
    $group = Group::factory()->create();
    $session = new ClassSession(['group_id' => $group->id, 'date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00']);
    $session->organization_id = $group->organization_id;
    $session->save();

    return $session;
}

function markUrl(ClassSession $session, Student $student): string
{
    return route('sessions.attendance.update', [$session, $student]);
}

test('guests cannot mark attendance', function () {
    $student = enrolledStudent($this->owner, $this->group);
    auth()->logout();

    $this->put(markUrl($this->session, $student), ['status' => 'present'])->assertRedirect(route('login'));
});

test('a student is marked present and the session becomes held', function () {
    $student = enrolledStudent($this->owner, $this->group);

    $this->put(markUrl($this->session, $student), ['status' => 'present'])->assertRedirect();

    $attendance = Attendance::firstOrFail();

    expect($attendance->student_id)->toBe($student->id)
        ->and($attendance->status)->toBe(AttendanceStatus::PRESENT)
        ->and($attendance->noted_by)->toBe($this->owner->id)
        ->and($attendance->organization_id)->toBe($this->owner->organization_id)
        ->and($this->session->fresh()->status)->toBe(SessionStatus::HELD);
});

test('tapping again changes the same record instead of adding one', function () {
    $student = enrolledStudent($this->owner, $this->group);

    foreach (['present', 'absent', 'late', 'present'] as $status) {
        $this->put(markUrl($this->session, $student), ['status' => $status])->assertSessionHasNoErrors();
    }

    expect(Attendance::count())->toBe(1)
        ->and(Attendance::firstOrFail()->status)->toBe(AttendanceStatus::PRESENT);
});

test('the status cycles present, absent, late and back to present', function () {
    expect(AttendanceStatus::PRESENT->next())->toBe(AttendanceStatus::ABSENT)
        ->and(AttendanceStatus::ABSENT->next())->toBe(AttendanceStatus::LATE)
        ->and(AttendanceStatus::LATE->next())->toBe(AttendanceStatus::PRESENT);
});

test('an invalid status is rejected', function () {
    $student = enrolledStudent($this->owner, $this->group);

    $this->put(markUrl($this->session, $student), ['status' => 'sleeping'])->assertSessionHasErrors('status');
    $this->put(markUrl($this->session, $student), [])->assertSessionHasErrors('status');

    expect(Attendance::count())->toBe(0);
});

test('a student who is not enrolled in the group is refused', function () {
    $stranger = Student::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->put(markUrl($this->session, $stranger), ['status' => 'present'])->assertRedirect();

    expect(Attendance::count())->toBe(0)->and($this->session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('an enrollment that ended before the session or starts after it does not count', function () {
    $ended = enrolledStudent($this->owner, $this->group, 'Ended', ['ended_at' => today()->subDay()->toDateString()]);
    $later = enrolledStudent($this->owner, $this->group, 'Later', ['started_at' => today()->addDay()->toDateString()]);

    $this->put(markUrl($this->session, $ended), ['status' => 'present']);
    $this->put(markUrl($this->session, $later), ['status' => 'present']);

    expect(Attendance::count())->toBe(0);
});

test('an enrollment that ends on the session day still counts', function () {
    $student = enrolledStudent($this->owner, $this->group, 'Last day', ['ended_at' => today()->toDateString()]);

    $this->put(markUrl($this->session, $student), ['status' => 'present']);

    expect(Attendance::count())->toBe(1);
});

test('an inactive student cannot be newly marked but keeps an existing record editable', function () {
    $student = enrolledStudent($this->owner, $this->group, 'Stopped', student: ['status' => StudentStatus::INACTIVE]);

    $this->put(markUrl($this->session, $student), ['status' => 'present']);
    expect(Attendance::count())->toBe(0);

    Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $student->id, 'status' => AttendanceStatus::PRESENT]);

    $this->put(markUrl($this->session, $student), ['status' => 'late']);

    expect(Attendance::firstOrFail()->status)->toBe(AttendanceStatus::LATE);
});

test('a student of another group is refused', function () {
    $otherGroup = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $student = enrolledStudent($this->owner, $otherGroup);

    $this->put(markUrl($this->session, $student), ['status' => 'present']);

    expect(Attendance::count())->toBe(0);
});

test('cancelled, moved and future sessions do not accept attendance', function (string $status, int $dayOffset) {
    $student = enrolledStudent($this->owner, $this->group);
    $session = $this->group->classSessions()->create([
        'date' => today()->addDays($dayOffset)->toDateString(),
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
        'status' => $status,
    ]);

    $this->put(markUrl($session, $student), ['status' => 'present']);

    expect(Attendance::count())->toBe(0)->and($session->fresh()->status->value)->toBe($status);
})->with([
    'cancelled' => ['cancelled', 0],
    'moved' => ['moved', 0],
    'tomorrow' => ['scheduled', 1],
]);

test('a past session still accepts attendance', function () {
    $student = enrolledStudent($this->owner, $this->group);
    $session = $this->group->classSessions()->create([
        'date' => today()->subDays(3)->toDateString(),
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
    ]);

    $this->put(markUrl($session, $student), ['status' => 'absent'])->assertSessionHasNoErrors();

    expect(Attendance::firstOrFail()->status)->toBe(AttendanceStatus::ABSENT)
        ->and($session->fresh()->status)->toBe(SessionStatus::HELD);
});

test('a held session can still be edited', function () {
    $student = enrolledStudent($this->owner, $this->group);
    $this->put(markUrl($this->session, $student), ['status' => 'present']);

    $this->put(markUrl($this->session, $student), ['status' => 'absent']);

    expect(Attendance::firstOrFail()->status)->toBe(AttendanceStatus::ABSENT)
        ->and($this->session->fresh()->status)->toBe(SessionStatus::HELD);
});

test('a session or student of another organization is not found', function () {
    $foreignSession = foreignAttendanceSession();
    $foreignStudent = Student::factory()->create();
    $student = enrolledStudent($this->owner, $this->group);

    $this->put(markUrl($foreignSession, $student), ['status' => 'present'])->assertNotFound();
    $this->put(markUrl($this->session, $foreignStudent), ['status' => 'present'])->assertNotFound();
});

test('attendance blocks cancelling the session', function () {
    $student = enrolledStudent($this->owner, $this->group);
    $this->put(markUrl($this->session, $student), ['status' => 'present']);

    $this->patch(route('groups.sessions.cancel', [$this->group, $this->session]));

    expect($this->session->fresh()->status)->toBe(SessionStatus::HELD);
});

test('mark all present only marks students without a record', function () {
    $absent = enrolledStudent($this->owner, $this->group, 'Absent');
    enrolledStudent($this->owner, $this->group, 'New 1');
    enrolledStudent($this->owner, $this->group, 'New 2');
    Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $absent->id, 'status' => AttendanceStatus::ABSENT]);

    $this->post(route('sessions.attendance.present', $this->session))->assertRedirect();

    expect(Attendance::count())->toBe(3)
        ->and(Attendance::where('status', AttendanceStatus::PRESENT)->count())->toBe(2)
        ->and(Attendance::where('student_id', $absent->id)->firstOrFail()->status)->toBe(AttendanceStatus::ABSENT)
        ->and($this->session->fresh()->status)->toBe(SessionStatus::HELD);
});

test('mark all present on an empty roster leaves the session planned', function () {
    $this->post(route('sessions.attendance.present', $this->session))->assertRedirect();

    expect(Attendance::count())->toBe(0)->and($this->session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('mark all present is refused for a future session', function () {
    enrolledStudent($this->owner, $this->group);
    $future = $this->group->classSessions()->create([
        'date' => today()->addDay()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00',
    ]);

    $this->post(route('sessions.attendance.present', $future))->assertRedirect();

    expect(Attendance::count())->toBe(0);
});
