<?php

use App\Actions\Groups\GenerateSessions;
use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-19 10:00:00');
});

function plannedSession(User $owner, string $date = '2026-12-26', string $start = '16:00:00', string $end = '17:30:00'): ClassSession
{
    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);

    return $group->classSessions()->create(['date' => $date, 'start_time' => $start, 'end_time' => $end]);
}

test('guests cannot cancel sessions', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);
    auth()->logout();

    $this->patch(route('groups.sessions.cancel', [$session->group_id, $session]))->assertRedirect(route('login'));
});

test('a scheduled session without attendance can be cancelled', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);

    $this->patch(route('groups.sessions.cancel', [$session->group_id, $session]))->assertRedirect();

    expect($session->fresh()->status)->toBe(SessionStatus::CANCELLED);
});

test('a session with attendance cannot be cancelled', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);
    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Attendance::query()->forceCreate([
        'organization_id' => $owner->organization_id,
        'class_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::PRESENT,
    ]);

    $this->patch(route('groups.sessions.cancel', [$session->group_id, $session]))->assertRedirect();

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('a held or already cancelled session cannot be cancelled', function (SessionStatus $status) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);
    $session->update(['status' => $status]);

    $this->patch(route('groups.sessions.cancel', [$session->group_id, $session]))->assertRedirect();

    expect($session->fresh()->status)->toBe($status);
})->with([SessionStatus::HELD, SessionStatus::CANCELLED, SessionStatus::MOVED]);

test('a session of another organization cannot be cancelled', function () {
    $owner = User::factory()->create();
    $foreign = User::factory()->create();
    $this->actingAs($foreign);
    $session = plannedSession($foreign);

    $this->actingAs($owner)->patch(route('groups.sessions.cancel', [$session->group_id, $session]))->assertNotFound();

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('a session cannot be cancelled through another group of the same organization', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);
    $other = Group::factory()->create(['organization_id' => $owner->organization_id]);

    $this->patch(route('groups.sessions.cancel', [$other, $session]))->assertNotFound();
});

test('a cancelled session frees its time and is not shown as upcoming', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = plannedSession($owner);
    $this->patch(route('groups.sessions.cancel', [$session->group_id, $session]));

    expect(ClassSession::query()->active()->overlapping('2026-12-26', '16:00:00', '17:30:00')->exists())->toBeFalse();

    $this->get(route('groups.edit', $session->group_id))
        ->assertInertia(fn ($page) => $page->has('upcomingSessions', 0));
});

test('saving the group does not bring a cancelled session back', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);
    $group->schedules()->create(['weekday' => 6, 'start_time' => '16:00:00', 'end_time' => '17:30:00']);
    app(GenerateSessions::class)->handle($group);

    $session = $group->classSessions()->orderBy('date')->firstOrFail();
    $this->patch(route('groups.sessions.cancel', [$group, $session]));
    app(GenerateSessions::class)->handle($group);

    expect($session->fresh()->status)->toBe(SessionStatus::CANCELLED)
        ->and($group->classSessions()->whereDate('date', $session->date)->count())->toBe(1);
});
