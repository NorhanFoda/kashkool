<?php

use App\Enums\AttendanceStatus;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday.
    Carbon::setTestNow('2026-12-19 10:00:00');
});

/**
 * A scheduled session of a new group in the owner's organization: Saturday 2026-12-26, 16:00 to 17:30.
 */
function sessionToPostpone(User $owner, ?Group $group = null, string $date = '2026-12-26', string $start = '16:00:00', string $end = '17:30:00'): ClassSession
{
    $group ??= Group::factory()->create(['organization_id' => $owner->organization_id]);

    return $group->classSessions()->create(['date' => $date, 'start_time' => $start, 'end_time' => $end]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function makeupPayload(array $overrides = []): array
{
    // Monday 2026-12-28.
    return ['date' => '2026-12-28', 'start_time' => '12:00', 'end_time' => '13:30', ...$overrides];
}

test('guests cannot postpone sessions', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    auth()->logout();

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertRedirect(route('login'));
});

test('a scheduled session without attendance is postponed to a makeup', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    $makeup = ClassSession::query()->where('source', SessionSource::MAKEUP)->sole();

    expect($session->fresh()->status)->toBe(SessionStatus::MOVED)
        ->and($makeup->group_id)->toBe($session->group_id)
        ->and($makeup->organization_id)->toBe($owner->organization_id)
        ->and($makeup->status)->toBe(SessionStatus::SCHEDULED)
        ->and($makeup->date->toDateString())->toBe('2026-12-28')
        ->and($makeup->start_time)->toBe('12:00:00')
        ->and($makeup->end_time)->toBe('13:30:00')
        ->and($makeup->rescheduled_from_id)->toBe($session->id)
        ->and($session->makeup->is($makeup))->toBeTrue()
        ->and($makeup->rescheduledFrom->is($session))->toBeTrue();
});

test('the makeup may be on the same day, before or after the original, even overlapping it', function (string $start, string $end) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    // The original is Saturday 2026-12-26, 16:00 to 17:30.
    $session = sessionToPostpone($owner);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload([
        'date' => '2026-12-26', 'start_time' => $start, 'end_time' => $end,
    ]))->assertSessionHasNoErrors();

    $makeup = ClassSession::query()->where('source', SessionSource::MAKEUP)->sole();

    expect($session->fresh()->status)->toBe(SessionStatus::MOVED)
        ->and($makeup->date->toDateString())->toBe('2026-12-26')
        ->and($makeup->start_time)->toBe($start.':00');
})->with([
    'after, overlapping' => ['17:00', '18:30'],
    'before, overlapping' => ['15:00', '16:30'],
    'after, not overlapping' => ['18:00', '19:00'],
    'before, not overlapping' => ['13:00', '14:30'],
    'containing the original' => ['15:00', '18:30'],
]);

test('the makeup cannot start at the same date and time as the original', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload([
        'date' => '2026-12-26', 'start_time' => '16:00', 'end_time' => '17:00',
    ]))->assertSessionHasErrors(['start_time' => __('groups.session_same_slot')]);

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED)
        ->and(ClassSession::count())->toBe(1);
});

test('a makeup overlapping another active session of the group is rejected and nothing changes', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    sessionToPostpone($owner, $session->group, '2026-12-28', '12:30:00', '13:30:00');

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasErrors(['start_time' => __('groups.session_overlap')]);

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED)
        ->and(ClassSession::count())->toBe(2);
});

test('a makeup may touch another session without overlapping it', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    sessionToPostpone($owner, date: '2026-12-28', start: '13:30:00', end: '14:30:00');

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    expect($session->fresh()->status)->toBe(SessionStatus::MOVED);
});

test('the makeup overlap check covers the other groups of the organization', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    sessionToPostpone($owner, date: '2026-12-28', start: '12:00:00', end: '13:00:00');

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasErrors('start_time');
});

test('a cancelled session of the group at the makeup time is brought back as the makeup', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $cancelled = sessionToPostpone($owner, $session->group, '2026-12-28', '12:00:00', '13:00:00');
    $cancelled->update(['status' => SessionStatus::CANCELLED]);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    $makeup = $cancelled->fresh();

    expect(ClassSession::count())->toBe(2)
        ->and($makeup->status)->toBe(SessionStatus::SCHEDULED)
        ->and($makeup->source)->toBe(SessionSource::MAKEUP)
        ->and($makeup->end_time)->toBe('13:30:00')
        ->and($makeup->rescheduled_from_id)->toBe($session->id);
});

test('a moved session of the group at the makeup start is rejected', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $moved = sessionToPostpone($owner, $session->group, '2026-12-28', '12:00:00', '13:00:00');
    $moved->update(['status' => SessionStatus::MOVED]);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasErrors(['start_time' => __('groups.session_exists')]);

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('a session with attendance cannot be postponed', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Attendance::query()->forceCreate([
        'organization_id' => $owner->organization_id,
        'class_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::PRESENT,
    ]);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED)
        ->and(ClassSession::count())->toBe(1);
});

test('a held or already moved session cannot be postponed', function (SessionStatus $status) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $session->update(['status' => $status]);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    expect($session->fresh()->status)->toBe($status)
        ->and(ClassSession::count())->toBe(1);
})->with([SessionStatus::HELD, SessionStatus::MOVED]);

test('a cancelled session gets a new date, even after its day has passed', function (string $today) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $session->update(['status' => SessionStatus::CANCELLED]);
    Carbon::setTestNow($today);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertSessionHasNoErrors();

    $makeup = ClassSession::query()->where('source', SessionSource::MAKEUP)->sole();

    expect($session->fresh()->status)->toBe(SessionStatus::MOVED)
        ->and($makeup->rescheduled_from_id)->toBe($session->id)
        ->and($makeup->date->toDateString())->toBe('2026-12-28');
})->with(['before its day' => '2026-12-20 10:00:00', 'after its day' => '2026-12-27 10:00:00']);

test('a session of another organization cannot be postponed', function () {
    $owner = User::factory()->create();
    $foreign = User::factory()->create();
    $this->actingAs($foreign);
    $session = sessionToPostpone($foreign);

    $this->actingAs($owner)
        ->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload())
        ->assertNotFound();

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('a session cannot be postponed through another group', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);
    $otherGroup = Group::factory()->create(['organization_id' => $owner->organization_id]);

    $this->patch(route('groups.sessions.postpone', [$otherGroup, $session]), makeupPayload())->assertNotFound();

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
});

test('invalid makeup data is rejected', function (array $overrides, string $field) {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload($overrides))
        ->assertSessionHasErrors($field);

    expect($session->fresh()->status)->toBe(SessionStatus::SCHEDULED);
})->with([
    'missing date' => [['date' => ''], 'date'],
    'date in the past' => [['date' => '2026-12-18'], 'date'],
    'missing start' => [['start_time' => ''], 'start_time'],
    'bad start format' => [['start_time' => '12h'], 'start_time'],
    'end before start' => [['start_time' => '14:00', 'end_time' => '13:00'], 'end_time'],
]);

test('the makeup replaces the original in the upcoming sessions of the edit page', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $session = sessionToPostpone($owner);

    $this->patch(route('groups.sessions.postpone', [$session->group_id, $session]), makeupPayload());

    $this->get(route('groups.edit', $session->group_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Edit')
            ->has('upcomingSessions', 1)
            ->where('upcomingSessions.0.source', 'makeup')
            ->where('upcomingSessions.0.date', '2026-12-28'));
});
