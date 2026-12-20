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
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday. The default test term is two months: 2026-12-19 .. 2027-02-18, which holds 9 Saturdays and 9 Mondays.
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
        'starts_on' => '2026-12-19',
        'term_months' => 2,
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

test('creating a group prepares its sessions for the whole term', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());

    $sessions = ClassSession::query()->orderBy('date')->get();

    // 9 Saturdays + 9 Mondays between 2026-12-19 and 2027-02-18.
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

test('sessions are prepared only inside the term', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload(['term_months' => 1]));

    $dates = ClassSession::query()->orderBy('date')->pluck('date')->map->toDateString();

    // 2026-12-19 .. 2027-01-18: 5 Saturdays and 5 Mondays.
    expect($dates->first())->toBe('2026-12-19')
        ->and($dates->last())->toBe('2027-01-18')
        ->and($dates)->toHaveCount(10);
});

test('a term can start in the future and no session is prepared before it', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('groups.store'), groupPayload(['starts_on' => '2027-02-06', 'term_months' => 1]))
        ->assertSessionHasNoErrors();

    $dates = ClassSession::query()->orderBy('date')->pluck('date')->map->toDateString();

    expect($dates->first())->toBe('2027-02-06')
        ->and($dates->last())->toBe('2027-03-01');
});

test('the term end is the day before the same date months later', function () {
    $group = Group::factory()->make(['starts_on' => '2027-01-31', 'term_months' => 1]);

    expect($group->endsOn()->toDateString())->toBe('2027-02-27');
});

test('a new term cannot start in the past', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('groups.store'), groupPayload(['starts_on' => '2026-12-18']))
        ->assertSessionHasErrors('starts_on');

    expect(Group::count())->toBe(0);
});

test('a group keeps its start date when other fields are edited later', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload());
    $group = Group::query()->sole();

    Carbon::setTestNow('2027-01-10 10:00:00');

    $this->put(route('groups.update', $group), groupPayload(['name' => 'اسم جديد']))
        ->assertSessionHasNoErrors();

    expect($group->fresh()->name)->toBe('اسم جديد');
});

test('invalid terms are rejected', function (array $overrides, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('groups.store'), groupPayload($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing start' => [['starts_on' => ''], 'starts_on'],
    'bad start' => [['starts_on' => 'soon'], 'starts_on'],
    'zero months' => [['term_months' => 0], 'term_months'],
    'too many months' => [['term_months' => 13], 'term_months'],
    'missing months' => [['term_months' => ''], 'term_months'],
]);

test('renewing the term prepares the sessions of the new period', function () {
    $this->actingAs(User::factory()->create())->post(route('groups.store'), groupPayload(['term_months' => 1]));
    $group = Group::query()->sole();

    Carbon::setTestNow('2027-01-20 10:00:00');
    $this->put(route('groups.update', $group), groupPayload(['starts_on' => '2027-01-23', 'term_months' => 1]))
        ->assertSessionHasNoErrors();

    $dates = ClassSession::query()->orderBy('date')->pluck('date')->map->toDateString();

    // The old sessions are history now (before today) and stay; the new term starts 2027-01-23.
    expect($dates->contains('2026-12-19'))->toBeTrue()
        ->and($dates->contains('2027-01-23'))->toBeTrue()
        ->and($dates->last())->toBe('2027-02-22');
});

test('shortening the term removes the future sessions outside it unless attendance was recorded', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post(route('groups.store'), groupPayload(['schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
    ]]));
    $group = Group::query()->sole();

    $kept = ClassSession::query()->whereDate('date', '2027-01-30')->sole();
    $student = Student::factory()->create(['organization_id' => $owner->organization_id]);
    Attendance::query()->forceCreate([
        'organization_id' => $owner->organization_id,
        'class_session_id' => $kept->id,
        'student_id' => $student->id,
        'status' => 'present',
    ]);

    $this->put(route('groups.update', $group), groupPayload(['term_months' => 1, 'schedules' => [
        ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
    ]]))->assertSessionHasNoErrors();

    $dates = ClassSession::query()->orderBy('date')->pluck('date')->map->toDateString();

    // Term is now 2026-12-19 .. 2027-01-18. Later Saturdays are gone, except the one with attendance.
    expect($dates->all())->toBe(['2026-12-19', '2026-12-26', '2027-01-02', '2027-01-09', '2027-01-16', '2027-01-30']);
});
