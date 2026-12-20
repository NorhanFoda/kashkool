<?php

use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\GroupSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday.
    Carbon::setTestNow('2026-12-19 10:00:00');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function extraPayload(array $overrides = []): array
{
    // Friday 2026-12-25, outside the weekly slots.
    return ['date' => '2026-12-25', 'start_time' => '12:00', 'end_time' => '13:00', ...$overrides];
}

function groupWithSaturdaySlot(User $owner): Group
{
    $group = Group::factory()->create(['organization_id' => $owner->organization_id]);
    GroupSchedule::query()->forceCreate([
        'organization_id' => $owner->organization_id,
        'group_id' => $group->id,
        'weekday' => 6,
        'start_time' => '16:00:00',
        'end_time' => '17:30:00',
    ]);

    return $group;
}

test('guests cannot add sessions', function () {
    $group = Group::factory()->create();

    $this->post(route('groups.sessions.store', $group), extraPayload())->assertRedirect(route('login'));
});

test('a one-off session can be added outside the weekly slots', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);

    $this->actingAs($owner)->post(route('groups.sessions.store', $group), extraPayload())
        ->assertSessionHasNoErrors();

    $session = ClassSession::query()->sole();

    expect($session->group_id)->toBe($group->id)
        ->and($session->organization_id)->toBe($owner->organization_id)
        ->and($session->date->toDateString())->toBe('2026-12-25')
        ->and($session->start_time)->toBe('12:00:00')
        ->and($session->end_time)->toBe('13:00:00')
        ->and($session->status)->toBe(SessionStatus::SCHEDULED)
        ->and($session->source)->toBe(SessionSource::EXTRA);
});

test('a session that only touches another one does not overlap', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $this->actingAs($owner);
    $group->classSessions()->create(['date' => '2026-12-26', 'start_time' => '16:00:00', 'end_time' => '17:30:00']);

    $this->post(route('groups.sessions.store', $group), extraPayload(['date' => '2026-12-26', 'start_time' => '17:30', 'end_time' => '18:30']))
        ->assertSessionHasNoErrors();
    $this->post(route('groups.sessions.store', $group), extraPayload(['date' => '2026-12-26', 'start_time' => '15:00', 'end_time' => '16:00']))
        ->assertSessionHasNoErrors();
});

test('a session overlapping another active one is rejected', function (string $start, string $end) {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $this->actingAs($owner);
    $group->classSessions()->create(['date' => '2026-12-26', 'start_time' => '16:00:00', 'end_time' => '17:30:00']);

    $this->post(route('groups.sessions.store', $group), extraPayload(['date' => '2026-12-26', 'start_time' => $start, 'end_time' => $end]))
        ->assertSessionHasErrors('start_time');

    expect(ClassSession::count())->toBe(1);
})->with([
    'inside' => ['16:30', '17:00'],
    'around' => ['15:00', '18:00'],
    'starts before and ends inside' => ['15:00', '16:30'],
    'starts inside and ends after' => ['17:00', '18:00'],
    'same time' => ['16:00', '17:30'],
]);

test('the overlap check covers the other groups of the organization', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner);
    $other = Group::factory()->create(['organization_id' => $owner->organization_id]);
    $other->classSessions()->create(['date' => '2026-12-25', 'start_time' => '12:30:00', 'end_time' => '13:30:00']);
    $group = groupWithSaturdaySlot($owner);

    $this->post(route('groups.sessions.store', $group), extraPayload())
        ->assertSessionHasErrors('start_time');
});

test('sessions of other organizations never conflict', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $foreign = Group::factory()->create();

    DB::table('class_sessions')->insert([
        'organization_id' => $foreign->organization_id,
        'group_id' => $foreign->id,
        'date' => '2026-12-25',
        'start_time' => '12:00:00',
        'end_time' => '13:00:00',
        'status' => 'scheduled',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($owner)->post(route('groups.sessions.store', $group), extraPayload())
        ->assertSessionHasNoErrors();

    expect(ClassSession::count())->toBe(1);
});

test('a cancelled session frees its time for another start time', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $this->actingAs($owner);
    $group->classSessions()->create([
        'date' => '2026-12-25', 'start_time' => '12:00:00', 'end_time' => '13:00:00', 'status' => SessionStatus::CANCELLED,
    ]);

    $this->post(route('groups.sessions.store', $group), extraPayload(['start_time' => '12:30', 'end_time' => '13:30']))
        ->assertSessionHasNoErrors();
});

test('the same start time as a cancelled session of the group brings that session back', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $this->actingAs($owner);
    $cancelled = $group->classSessions()->create([
        'date' => '2026-12-25', 'start_time' => '12:00:00', 'end_time' => '12:30:00', 'status' => SessionStatus::CANCELLED,
    ]);

    $this->post(route('groups.sessions.store', $group), extraPayload())->assertSessionHasNoErrors();

    $session = ClassSession::query()->sole();

    expect($session->id)->toBe($cancelled->id)
        ->and($session->status)->toBe(SessionStatus::SCHEDULED)
        ->and($session->source)->toBe(SessionSource::EXTRA)
        ->and($session->end_time)->toBe('13:00:00');
});

test('the same start time as a moved session of the group is rejected with a clear error', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);
    $this->actingAs($owner);
    $group->classSessions()->create([
        'date' => '2026-12-25', 'start_time' => '12:00:00', 'end_time' => '13:00:00', 'status' => SessionStatus::MOVED,
    ]);

    $this->post(route('groups.sessions.store', $group), extraPayload())
        ->assertSessionHasErrors(['start_time' => __('groups.session_exists')]);
});

test('invalid session data is rejected', function (array $overrides, string $field) {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);

    $this->actingAs($owner)->post(route('groups.sessions.store', $group), extraPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(ClassSession::count())->toBe(0);
})->with([
    'missing date' => [['date' => ''], 'date'],
    'past date' => [['date' => '2026-12-18'], 'date'],
    'bad date' => [['date' => 'tomorrow'], 'date'],
    'missing start' => [['start_time' => ''], 'start_time'],
    'bad time' => [['start_time' => '4pm'], 'start_time'],
    'end before start' => [['start_time' => '14:00', 'end_time' => '13:00'], 'end_time'],
    'end equals start' => [['start_time' => '13:00', 'end_time' => '13:00'], 'end_time'],
]);

test('today is accepted as the date', function () {
    $owner = User::factory()->create();
    $group = groupWithSaturdaySlot($owner);

    $this->actingAs($owner)->post(route('groups.sessions.store', $group), extraPayload(['date' => '2026-12-19']))
        ->assertSessionHasNoErrors();
});

test('a group of another organization cannot get a session', function () {
    $owner = User::factory()->create();
    $foreign = Group::factory()->create();

    $this->actingAs($owner)->post(route('groups.sessions.store', $foreign), extraPayload())->assertNotFound();
});

test('a one-off session survives a change of the weekly schedule', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $this->post(route('groups.sessions.store', $group), extraPayload())->assertSessionHasNoErrors();

    $this->put(route('groups.update', $group), groupPayload(['schedules' => [
        ['weekday' => 0, 'start_time' => '09:00', 'end_time' => '10:00'],
    ]]))->assertSessionHasNoErrors();

    $extra = ClassSession::query()->where('source', SessionSource::EXTRA)->sole();

    expect($extra->date->toDateString())->toBe('2026-12-25')
        ->and($extra->start_time)->toBe('12:00:00')
        ->and($extra->end_time)->toBe('13:00:00');
});

test('generated sessions are marked as scheduled and the edit page tells them from extra ones', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();
    $this->post(route('groups.sessions.store', $group), extraPayload());

    expect(ClassSession::query()->where('source', SessionSource::SCHEDULED)->count())->toBe(18);

    $this->get(route('groups.edit', $group))->assertInertia(fn (Assert $page) => $page
        ->where('upcomingSessions.0.source', 'scheduled')
        ->where('upcomingSessions.0.source_label', 'من الجدول'));
});
