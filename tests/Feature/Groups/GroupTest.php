<?php

use App\Actions\Groups\GenerateSessions;
use App\Enums\FeeType;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday. Sessions are prepared for 60 days ahead: 2026-12-19 .. 2027-02-17.
    Carbon::setTestNow('2026-12-19 10:00:00');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function groupPayload(array $overrides = []): array
{
    return [
        'name' => 'رياضيات - الصف الخامس',
        'subject' => 'رياضيات',
        'level' => 'الصف الخامس',
        'fee_type' => 'monthly',
        'fee_amount' => '200.50',
        'due_day' => 5,
        'schedules' => [
            ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
            ['weekday' => 1, 'start_time' => '10:00', 'end_time' => '11:30'],
        ],
        ...$overrides,
    ];
}

test('guests are redirected to the login page', function () {
    $this->get(route('groups.index'))->assertRedirect(route('login'));
});

test('the groups page lists only the groups of the user organization', function () {
    $owner = User::factory()->create();
    Group::factory()->count(2)->create(['organization_id' => $owner->organization_id]);
    Group::factory()->count(3)->create();

    $this->actingAs($owner)->get(route('groups.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Index')
            ->has('groups', 2));
});

test('the create page lists the weekdays starting from Saturday', function () {
    $this->actingAs(User::factory()->create())->get(route('groups.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Create')
            ->has('weekdays', 7)
            ->where('weekdays.0', ['value' => 6, 'label' => 'السبت']));
});

test('a group is created with its weekly slots', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->post(route('groups.store'), groupPayload())
        ->assertRedirect(route('groups.index'));

    $group = Group::query()->sole();

    expect($group->organization_id)->toBe($owner->organization_id)
        ->and($group->name)->toBe('رياضيات - الصف الخامس')
        ->and($group->subject)->toBe('رياضيات')
        ->and($group->level)->toBe('الصف الخامس')
        ->and($group->schedules)->toHaveCount(2)
        ->and($group->schedules->pluck('weekday')->sort()->values()->all())->toBe([1, 6])
        ->and($group->schedules->firstWhere('weekday', 6)->start_time)->toBe('16:00:00');
});

test('creating a group prepares its sessions for the next 60 days', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());

    $sessions = ClassSession::query()->orderBy('date')->get();

    // 9 Saturdays + 9 Mondays between 2026-12-19 and 2027-02-17.
    expect($sessions)->toHaveCount(18)
        ->and($sessions->first()->date->toDateString())->toBe('2026-12-19')
        ->and($sessions->first()->start_time)->toBe('16:00:00')
        ->and($sessions->first()->end_time)->toBe('17:30:00')
        ->and($sessions->last()->date->toDateString())->toBe('2027-02-15')
        ->and($sessions->pluck('date')->every(fn ($date) => in_array($date->dayOfWeek, [1, 6], true)))->toBeTrue();
});

test('invalid groups are rejected', function (array $overrides, string $errorKey) {
    $this->actingAs(User::factory()->create())
        ->post(route('groups.store'), groupPayload($overrides))
        ->assertSessionHasErrors($errorKey);

    expect(Group::count())->toBe(0)
        ->and(ClassSession::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing subject' => [['subject' => ''], 'subject'],
    'missing level' => [['level' => ''], 'level'],
    'missing fee type' => [['fee_type' => ''], 'fee_type'],
    'unknown fee type' => [['fee_type' => 'package'], 'fee_type'],
    'zero fee' => [['fee_amount' => '0'], 'fee_amount'],
    'fee with three decimals' => [['fee_amount' => '10.123'], 'fee_amount'],
    'monthly without due day' => [['due_day' => null], 'due_day'],
    'due day too late' => [['due_day' => 8], 'due_day'],
    'due day too early' => [['due_day' => 0], 'due_day'],
    'no slots' => [['schedules' => []], 'schedules'],
    'unknown weekday' => [['schedules' => [['weekday' => 9, 'start_time' => '16:00', 'end_time' => '17:00']]], 'schedules.0.weekday'],
    'bad time format' => [['schedules' => [['weekday' => 6, 'start_time' => '4pm', 'end_time' => '17:00']]], 'schedules.0.start_time'],
    'end before start' => [['schedules' => [['weekday' => 6, 'start_time' => '17:00', 'end_time' => '16:00']]], 'schedules.0.end_time'],
    'duplicate slots' => [['schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:00'],
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '18:00'],
    ]], 'schedules'],
]);

test('the fee is stored in piasters', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());

    $group = Group::query()->sole();

    expect($group->fee_type)->toBe(FeeType::MONTHLY)
        ->and($group->fee_amount)->toBe(20050)
        ->and($group->due_day)->toBe(5);
});

test('a per session group ignores the due day', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload([
        'fee_type' => 'per_session',
        'fee_amount' => '50',
        'due_day' => 10,
    ]))->assertSessionHasNoErrors();

    $group = Group::query()->sole();

    expect($group->fee_type)->toBe(FeeType::PER_SESSION)
        ->and($group->fee_amount)->toBe(5000)
        ->and($group->due_day)->toBeNull();
});

test('a per session group does not need a due day', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload([
        'fee_type' => 'per_session',
        'fee_amount' => '50',
        'due_day' => null,
    ]))->assertSessionHasNoErrors();

    expect(Group::query()->sole()->due_day)->toBeNull();
});

test('changing a monthly group to per session clears its due day', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $this->put(route('groups.update', $group), groupPayload([
        'fee_type' => 'per_session',
        'fee_amount' => '60',
    ]))->assertSessionHasNoErrors();

    expect($group->refresh()->due_day)->toBeNull()
        ->and($group->fee_amount)->toBe(6000);
});

test('the pages receive the fee in pounds and the fee type options', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $this->get(route('groups.create'))->assertInertia(fn (Assert $page) => $page
        ->has('feeTypes', 2)
        ->where('feeTypes.0', ['value' => 'monthly', 'label' => 'شهري']));

    $this->get(route('groups.edit', $group))->assertInertia(fn (Assert $page) => $page
        ->where('group.fee_type', 'monthly')
        ->where('group.fee_amount', 200.5)
        ->where('group.due_day', 5));
});

test('the edit page shows the group with its slots and upcoming sessions', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $this->get(route('groups.edit', $group))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('groups/Edit')
            ->where('group.id', $group->id)
            ->has('group.schedules', 2)
            ->where('group.schedules.0.weekday_label', 'السبت')
            ->has('upcomingSessions', 8));
});

test('changing the slots removes obsolete future sessions but keeps those with attendance', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    $firstSaturday = ClassSession::query()->whereDate('date', '2026-12-19')->sole();
    Attendance::create(['class_session_id' => $firstSaturday->id, 'student_id' => $student->id]);

    $this->put(route('groups.update', $group), groupPayload([
        'schedules' => [['weekday' => 1, 'start_time' => '10:00', 'end_time' => '11:30']],
    ]))->assertRedirect(route('groups.index'));

    $sessions = ClassSession::query()->get();

    expect($group->schedules()->count())->toBe(1)
        // 9 Mondays remain once, plus the Saturday that already has attendance.
        ->and($sessions)->toHaveCount(10)
        ->and($sessions->filter(fn ($session) => $session->date->dayOfWeek === 6)->pluck('id')->all())->toBe([$firstSaturday->id]);
});

test('changing only the end time of a slot updates its future sessions', function () {
    $this->actingAs(User::factory()->create());
    $this->post(route('groups.store'), groupPayload(['schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
    ]]));
    $group = Group::query()->sole();

    $this->put(route('groups.update', $group), groupPayload(['schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '18:00'],
    ]]));

    expect(ClassSession::count())->toBe(9)
        ->and(ClassSession::query()->pluck('end_time')->unique()->all())->toBe(['18:00:00']);
});

test('adding a slot prepares its sessions without duplicating the existing ones', function () {
    $this->actingAs(User::factory()->create());
    $this->post(route('groups.store'), groupPayload(['schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
    ]]));
    $group = Group::query()->sole();

    expect(ClassSession::count())->toBe(9);

    $this->put(route('groups.update', $group), groupPayload());

    expect(ClassSession::count())->toBe(18);
});

test('generating sessions twice does not create duplicates', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $created = app(GenerateSessions::class)->handle($group);

    expect($created)->toBe(0)
        ->and(ClassSession::count())->toBe(18);
});

test('the generate command prepares sessions for the groups of every organization', function () {
    $first = Group::factory()->create();
    $second = Group::factory()->create();

    foreach ([$first, $second] as $group) {
        DB::table('group_schedules')->insert([
            'organization_id' => $group->organization_id,
            'group_id' => $group->id,
            'weekday' => 6,
            'start_time' => '16:00:00',
            'end_time' => '17:30:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->artisan('sessions:generate')->assertSuccessful();

    expect(ClassSession::query()->where('group_id', $first->id)->count())->toBe(9)
        ->and(ClassSession::query()->where('group_id', $second->id)->count())->toBe(9);
});

test('groups of another organization cannot be opened, changed or deleted', function () {
    $owner = User::factory()->create();
    $foreign = Group::factory()->create();

    $this->actingAs($owner);

    $this->get(route('groups.edit', $foreign))->assertNotFound();
    $this->put(route('groups.update', $foreign), groupPayload())->assertNotFound();
    $this->delete(route('groups.destroy', $foreign))->assertNotFound();

    expect(Group::withoutGlobalScopes()->whereKey($foreign->id)->exists())->toBeTrue();
});

test('a group without students can be deleted together with its sessions', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    $this->delete(route('groups.destroy', $group))->assertRedirect(route('groups.index'));

    expect(Group::count())->toBe(0)
        ->and(ClassSession::count())->toBe(0);
});

test('a group with students cannot be deleted', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();
    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $group->id, 'started_at' => '2026-12-19']);

    $this->delete(route('groups.destroy', $group))->assertRedirect();

    expect(Group::count())->toBe(1)
        ->and(ClassSession::count())->toBe(18);
});
