<?php

use App\Actions\Groups\GenerateSessions;
use App\Enums\ChangeNews;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SessionSource;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday 2027-01-02. The group meets every Monday at 4 in the afternoon.
    $this->travelTo('2027-01-02 10:00:00');
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create([
        'organization_id' => $this->owner->organization_id,
        'name' => 'Math',
        'starts_on' => '2027-01-02',
        'term_months' => 2,
    ]);
    $this->group->schedules()->create(['weekday' => 1, 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    app(GenerateSessions::class)->handle($this->group);
});

function stoppedGroupChild(string $name, Guardian ...$guardians): Student
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, 'name' => $name]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => test()->group->id, 'started_at' => '2026-12-01']);

    foreach ($guardians as $guardian) {
        $student->guardians()->attach($guardian->id, ['is_primary' => false]);
    }

    return $student;
}

function stoppedGroupParent(array $attributes = []): Guardian
{
    return Guardian::factory()->create(['organization_id' => test()->owner->organization_id, ...$attributes]);
}

function switchGroup(): TestResponse
{
    return test()->patch(route('groups.status', test()->group));
}

test('stopping a group tells every guardian once and opens the messages', function () {
    $parent = stoppedGroupParent();
    stoppedGroupChild('Omar', $parent, stoppedGroupParent());
    stoppedGroupChild('Ali', $parent);

    switchGroup()->assertRedirect(route('messages.index', ['type' => 'group_change']));

    $message = Message::query()->where('guardian_id', $parent->id)->sole();

    expect(Message::query()->count())->toBe(2)
        ->and($message->type)->toBe(MessageType::GROUP_CHANGE)
        ->and($message->news)->toBe(ChangeNews::GROUP_STOPPED)
        ->and($message->status)->toBe(MessageStatus::PREPARED)
        ->and($message->group_id)->toBe($this->group->id)
        ->and($message->body)->toContain('Math')
        ->toContain('Ali وOmar')
        ->toContain('02/01/2027')
        ->toContain('اتوقفت')
        ->not->toContain('{');

    $this->get(route('messages.index', ['type' => 'group_change']))->assertInertia(fn (Assert $page) => $page->has('messages.data', 2));
});

test('turning the group on tells the guardians who knew it stopped, with the first session', function () {
    $told = stoppedGroupParent();
    stoppedGroupChild('Omar', $told, stoppedGroupParent());
    switchGroup();
    Message::query()->where('guardian_id', $told->id)->sole()->update(['status' => MessageStatus::SENT_MARKED]);

    switchGroup()->assertRedirect(route('messages.index', ['type' => 'group_change']));

    $message = Message::query()->where('status', MessageStatus::PREPARED)->sole();

    expect($message->guardian_id)->toBe($told->id)
        ->and($message->news)->toBe(ChangeNews::GROUP_RESUMED)
        ->and($message->body)->toContain('04/01/2027')
        ->toContain('4:00 مساءً')
        ->not->toContain('{')
        ->and(Message::query()->count())->toBe(2);
});

test('a group that is back before anyone was told sends nothing', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    switchGroup();

    $this->from(route('groups.index'));
    switchGroup()->assertRedirect(route('groups.index'));

    expect(Message::query()->count())->toBe(0);
});

test('a group that is back with no coming session says the date comes later', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    switchGroup();
    Message::query()->sole()->update(['status' => MessageStatus::SENT_MARKED]);
    $this->travelTo('2027-04-01 10:00:00');

    switchGroup();

    expect(Message::query()->where('status', MessageStatus::PREPARED)->sole()->body)
        ->toContain('هنبلغ حضرتك بميعادها')
        ->not->toContain('{');
});

/**
 * Saves the group with these weekly times; everything else stays as it is.
 *
 * @param  list<array{weekday: int, start_time: string, end_time: string}>  $slots
 */
function saveGroupTimes(array $slots, array $overrides = []): TestResponse
{
    return test()->put(route('groups.update', test()->group), [
        'name' => 'Math', 'subject' => 'Math', 'level' => 'Grade 5', 'fee_type' => 'monthly', 'fee_amount' => '200',
        'due_day' => 5, 'starts_on' => '2027-01-02', 'term_months' => 2, 'schedules' => $slots, ...$overrides,
    ]);
}

const MONDAY_AT_FOUR = ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:00'];
const TUESDAY_AT_ELEVEN = ['weekday' => 2, 'start_time' => '11:00', 'end_time' => '12:30'];
const SATURDAY_AT_SIX = ['weekday' => 6, 'start_time' => '18:00', 'end_time' => '19:00'];

function tellEveryone(): void
{
    Message::query()->where('status', MessageStatus::PREPARED)->update(['status' => MessageStatus::SENT_MARKED]);
}

test('changing the weekly times tells every guardian the new times and the first session', function () {
    stoppedGroupChild('Omar', stoppedGroupParent(), stoppedGroupParent());

    saveGroupTimes([TUESDAY_AT_ELEVEN, SATURDAY_AT_SIX])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('messages.index', ['type' => 'group_change']));

    $messages = Message::query()->get();

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->news)->toBe(ChangeNews::GROUP_RESCHEDULED)
        ->and($messages[0]->body)->toContain('اتغيرت')
        ->toContain('11:00 صباحًا لـ 12:30 مساءً')
        ->toContain('6:00 مساءً لـ 7:00 مساءً')
        ->toContain('02/01/2027') // today is Saturday: the first session is this evening
        ->not->toContain('{');
});

test('saving a group with the same weekly times tells nobody', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());

    saveGroupTimes([MONDAY_AT_FOUR], ['name' => 'Renamed', 'fee_amount' => '250'])->assertRedirect(route('groups.index'));

    expect(Message::query()->count())->toBe(0);
});

test('times that change twice are told once when nobody heard the first change, and again when they did', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());

    saveGroupTimes([TUESDAY_AT_ELEVEN]);
    saveGroupTimes([SATURDAY_AT_SIX]);
    expect(Message::query()->sole()->body)->toContain('6:00 مساءً')->not->toContain('11:00 صباحًا');

    tellEveryone();
    saveGroupTimes([TUESDAY_AT_ELEVEN]);
    expect(Message::query()->where('status', MessageStatus::PREPARED)->sole()->body)->toContain('11:00 صباحًا')
        ->and(Message::query()->count())->toBe(2);
});

test('times changed while the group is stopped are told to everyone when it is back', function () {
    $told = stoppedGroupParent();
    stoppedGroupChild('Omar', $told, stoppedGroupParent());
    switchGroup();
    Message::query()->where('guardian_id', $told->id)->sole()->update(['status' => MessageStatus::SENT_MARKED]);

    saveGroupTimes([TUESDAY_AT_ELEVEN])->assertRedirect(route('groups.index'));
    expect(Message::query()->where('news', ChangeNews::GROUP_RESCHEDULED)->count())->toBe(0);

    switchGroup();

    $ready = Message::query()->where('news', ChangeNews::GROUP_RESUMED)->get();

    expect($ready)->toHaveCount(2)
        ->and($ready[0]->body)->toContain('11:00 صباحًا')
        ->and($this->group->fresh()->reschedule_pending)->toBeFalse();
});

test('new times nobody heard of are not lost when the group stops', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    saveGroupTimes([TUESDAY_AT_ELEVEN]);

    switchGroup();
    switchGroup();

    expect(Message::query()->sole()->news)->toBe(ChangeNews::GROUP_RESUMED)
        ->and(Message::query()->sole()->body)->toContain('11:00 صباحًا');
});

test('a guardian who still thinks the group is stopped hears that it is back with its new times', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    switchGroup();
    tellEveryone();
    switchGroup();

    saveGroupTimes([TUESDAY_AT_ELEVEN]);

    $message = Message::query()->where('status', MessageStatus::PREPARED)->sole();

    expect($message->news)->toBe(ChangeNews::GROUP_RESUMED)
        ->and($message->body)->toContain('رجعت')->toContain('11:00 صباحًا');
});

test('students who left or are stopped do not count, and an opted-out guardian is skipped', function () {
    stoppedGroupChild('Stopped', stoppedGroupParent())->update(['status' => 'inactive']);
    $left = stoppedGroupChild('Left', stoppedGroupParent());
    Enrollment::query()->where('student_id', $left->id)->firstOrFail()->update(['ended_at' => '2026-12-31']);
    $optedOut = stoppedGroupParent(['opted_out_at' => now()]);
    stoppedGroupChild('Omar', $optedOut);

    switchGroup();

    $message = Message::query()->sole();

    expect($message->guardian_id)->toBe($optedOut->id)
        ->and($message->status)->toBe(MessageStatus::SKIPPED);
});

test('stopping the group removes an unopened message that promised a makeup', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    $session = $this->group->classSessions()->orderBy('date')->firstOrFail();
    $this->patch(route('groups.sessions.postpone', [$this->group, $session]), ['date' => '2027-01-05', 'start_time' => '12:00', 'end_time' => '13:00'])
        ->assertSessionHasNoErrors();
    expect(Message::query()->sole()->news)->toBe(ChangeNews::SESSION_POSTPONED)
        ->and($this->group->classSessions()->where('source', SessionSource::MAKEUP)->count())->toBe(1);

    switchGroup();

    expect(Message::query()->sole()->news)->toBe(ChangeNews::GROUP_STOPPED);
});

test('a group message can be put back to the standard text', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    switchGroup();
    $message = Message::query()->sole();
    $original = $message->body;

    $this->patch(route('messages.body.update', $message), ['body' => 'Special text']);
    $this->travelTo('2027-01-04 10:00:00');
    $this->delete(route('messages.body.destroy', $message));

    // Still the day the group stopped, not today.
    expect($message->fresh()->body)->toBe($original);
});

test('the owner edits the texts and switches the types off', function () {
    stoppedGroupChild('Omar', stoppedGroupParent());
    $payload = [
        'absence' => true, 'lateness' => true, 'session_change' => true, 'group_change' => true,
        'change_templates' => ['group_stopped' => 'Stopped: {student} {date}'],
    ];

    $this->patch(route('notifications.update'), $payload)->assertSessionHasNoErrors();
    switchGroup();
    expect(Message::query()->sole()->body)->toBe('Stopped: Omar 02/01/2027');

    // An unopened message follows the new text.
    $this->patch(route('notifications.update'), [...$payload, 'change_templates' => ['group_stopped' => 'New {student}']]);
    expect(Message::query()->sole()->body)->toBe('New Omar');

    $this->patch(route('notifications.update'), [...$payload, 'group_change' => false]);
    expect(Message::query()->count())->toBe(0);
});

test('a change text takes only its own placeholders', function () {
    $this->patch(route('notifications.update'), [
        'absence' => true, 'lateness' => true, 'session_change' => true, 'group_change' => true,
        'change_templates' => ['group_stopped' => 'At {new_time}', 'session_postponed' => 'At {new_time}'],
    ])->assertSessionHasErrors('change_templates.group_stopped')->assertSessionDoesntHaveErrors('change_templates.session_postponed');
});

test('a form without the change texts leaves them as they are', function () {
    $all = ['absence' => true, 'lateness' => true, 'session_change' => false, 'group_change' => true, 'change_templates' => ['session_cancelled' => 'Mine {student}']];
    $this->patch(route('notifications.update'), $all)->assertSessionHasNoErrors();

    $this->patch(route('notifications.update'), ['absence' => true, 'lateness' => false])->assertSessionHasNoErrors();

    $organization = $this->owner->organization->fresh();

    expect($organization->messageTemplate(ChangeNews::SESSION_CANCELLED))->toBe('Mine {student}')
        ->and($organization->notificationEnabled(MessageType::SESSION_CHANGE))->toBeFalse();
});

test('the settings page gives every change text with its placeholders', function () {
    $this->get(route('notifications.edit'))->assertInertia(fn (Assert $page) => $page
        ->has('changes', 2)
        ->where('changes.0.type', 'session_change')
        ->where('changes.0.enabled', true)
        ->has('changes.0.texts', 4)
        ->has('changes.0.texts.1.placeholders', 9)
        ->where('changes.1.type', 'group_change')
        ->has('changes.1.texts', 3));
});
