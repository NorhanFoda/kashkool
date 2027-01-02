<?php

use App\Enums\ChangeNews;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Saturday.
    $this->travelTo('2026-12-19 10:00:00');
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    // The weekly session: Saturday 2026-12-26 at 4 in the afternoon.
    $this->group->schedules()->create(['weekday' => 6, 'start_time' => '16:00:00', 'end_time' => '17:30:00']);
    $this->session = $this->group->classSessions()->create(['date' => '2026-12-26', 'start_time' => '16:00:00', 'end_time' => '17:30:00']);
});

/**
 * A student enrolled in the group since last month, with the given guardians.
 */
function groupChild(string $name, Guardian ...$guardians): Student
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, 'name' => $name]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => test()->group->id, 'started_at' => '2026-11-19']);

    foreach ($guardians as $guardian) {
        $student->guardians()->attach($guardian->id, ['is_primary' => false]);
    }

    return $student;
}

function groupParent(array $attributes = []): Guardian
{
    return Guardian::factory()->create(['organization_id' => test()->owner->organization_id, ...$attributes]);
}

function cancelTheSession(?ClassSession $session = null): TestResponse
{
    $session ??= test()->session;

    return test()->patch(route('groups.sessions.cancel', [$session->group_id, $session]));
}

function postponeTheSession(array $overrides = []): TestResponse
{
    $session = test()->session;

    // Monday 2026-12-28.
    return test()->patch(route('groups.sessions.postpone', [$session->group_id, $session]), [
        'date' => '2026-12-28', 'start_time' => '11:30', 'end_time' => '13:00', ...$overrides,
    ]);
}

/**
 * Adding a session at the time of the cancelled one brings it back.
 */
function bringTheSessionBack(): TestResponse
{
    return test()->post(route('groups.sessions.store', test()->group), ['date' => '2026-12-26', 'start_time' => '16:00', 'end_time' => '17:30']);
}

/**
 * A session outside the weekly slots: Friday 2026-12-25 at 6 in the evening.
 */
function addAnExtraSession(): TestResponse
{
    return test()->post(route('groups.sessions.store', test()->group), ['date' => '2026-12-25', 'start_time' => '18:00', 'end_time' => '19:00']);
}

test('cancelling a session prepares one message per guardian and opens them', function () {
    $father = groupParent();
    $mother = groupParent();
    groupChild('Omar', $father, $mother);

    cancelTheSession()->assertRedirect(route('sessions.messages.index', $this->session));

    $messages = Message::query()->orderBy('id')->get();

    expect($messages)->toHaveCount(2)
        ->and($messages->pluck('guardian_id')->sort()->values()->all())->toBe([$father->id, $mother->id])
        ->and($messages->pluck('type')->unique()->all())->toBe([MessageType::SESSION_CHANGE])
        ->and($messages->pluck('status')->unique()->all())->toBe([MessageStatus::PREPARED])
        ->and($messages[0]->class_session_id)->toBe($this->session->id)
        ->and($messages[0]->body)->toContain('Math')
        ->toContain('Omar')
        ->toContain('26/12/2026')
        ->toContain('4:00 مساءً')
        ->toContain('اتلغت')
        ->not->toContain('{');
});

test('postponing a session tells the guardians the new date and time', function () {
    groupChild('Omar', groupParent());

    postponeTheSession()->assertSessionHasNoErrors()->assertRedirect(route('sessions.messages.index', $this->session));

    expect(Message::query()->sole()->body)
        ->toContain('26/12/2026')
        ->toContain('4:00 مساءً')
        ->toContain('28/12/2026')
        ->toContain('11:30 صباحًا')
        ->toContain('اتأجلت')
        ->not->toContain('{');
});

test('a guardian with two children in the group gets one message that names both', function () {
    $parent = groupParent();
    groupChild('Omar', $parent);
    groupChild('Ali', $parent);

    cancelTheSession();

    expect(Message::query()->sole()->body)->toContain('Ali وOmar');
});

test('only the active students of the group on that day count', function () {
    groupChild('Stopped', groupParent())->update(['status' => 'inactive']);
    $left = groupChild('Left', groupParent());
    Enrollment::query()->where('student_id', $left->id)->firstOrFail()->update(['ended_at' => '2026-12-20']);
    $elsewhere = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $elsewhere->guardians()->attach(groupParent()->id, ['is_primary' => true]);
    $here = groupParent();
    groupChild('Omar', $here);

    cancelTheSession();

    expect(Message::query()->sole()->guardian_id)->toBe($here->id);
});

test('a guardian who stopped the messages gets a skipped row', function () {
    groupChild('Omar', groupParent(['opted_out_at' => now()]), groupParent());

    cancelTheSession();

    expect(Message::query()->where('status', MessageStatus::SKIPPED)->count())->toBe(1)
        ->and(Message::query()->where('status', MessageStatus::PREPARED)->count())->toBe(1);
});

test('without guardians to tell the teacher stays on the group page', function () {
    groupChild('Omar');

    $this->from(route('groups.edit', $this->group));
    cancelTheSession()->assertRedirect(route('groups.edit', $this->group));

    expect($this->session->fresh()->status)->toBe(SessionStatus::CANCELLED)
        ->and(Message::query()->count())->toBe(0);
});

test('a session that already passed is cancelled without messages', function () {
    groupChild('Omar', groupParent());
    $past = $this->group->classSessions()->create(['date' => '2026-12-18', 'start_time' => '16:00:00', 'end_time' => '17:30:00']);

    cancelTheSession($past);

    expect($past->fresh()->status)->toBe(SessionStatus::CANCELLED)
        ->and(Message::query()->count())->toBe(0);
});

test('a session that cannot be cancelled prepares nothing', function () {
    groupChild('Omar', groupParent());
    $this->session->update(['status' => SessionStatus::HELD]);

    cancelTheSession();

    expect(Message::query()->count())->toBe(0);
});

test('a center that switched these messages off still cancels the session', function () {
    groupChild('Omar', groupParent());
    $this->owner->organization->update(['settings' => ['notifications' => ['session_change' => false]]]);

    cancelTheSession();

    expect($this->session->fresh()->status)->toBe(SessionStatus::CANCELLED)
        ->and(Message::query()->count())->toBe(0);
});

test('bringing a cancelled session back tells only the guardians who were told it was cancelled', function () {
    $told = groupParent();
    groupChild('Omar', $told, groupParent());
    cancelTheSession();
    Message::query()->where('guardian_id', $told->id)->sole()->update(['status' => MessageStatus::SENT_MARKED, 'sent_at' => now()]);

    bringTheSessionBack()->assertSessionHasNoErrors()->assertRedirect(route('messages.index', ['type' => 'session_change']));

    $messages = Message::query()->orderBy('id')->get();

    // The sent "cancelled" stays as history, the unopened one is gone, and "it is back" is ready for the same guardian.
    expect($this->session->fresh()->status)->toBe(SessionStatus::SCHEDULED)
        ->and($messages)->toHaveCount(2)
        ->and($messages->pluck('guardian_id')->unique()->all())->toBe([$told->id])
        ->and($messages[0]->news)->toBe(ChangeNews::SESSION_CANCELLED)
        ->and($messages[0]->status)->toBe(MessageStatus::SENT_MARKED)
        ->and($messages[1]->news)->toBe(ChangeNews::SESSION_RESTORED)
        ->and($messages[1]->status)->toBe(MessageStatus::PREPARED)
        ->and($messages[1]->body)->toContain('رجعت')
        ->toContain('26/12/2026')
        ->toContain('4:00 مساءً')
        ->not->toContain('{');
});

test('nobody is told a session is back when nobody knew it was cancelled', function () {
    groupChild('Omar', groupParent());
    cancelTheSession();

    $this->from(route('groups.edit', $this->group));
    bringTheSessionBack()->assertRedirect(route('groups.edit', $this->group));

    expect(Message::query()->count())->toBe(0);
});

test('only the latest news goes out when a session keeps changing', function () {
    groupChild('Omar', groupParent());
    $tell = fn () => Message::query()->where('status', MessageStatus::PREPARED)->sole()->update(['status' => MessageStatus::SENT_MARKED]);

    cancelTheSession();
    $tell();

    // Back and cancelled again before anyone opened "it is back": the guardian already knows it is cancelled.
    bringTheSessionBack();
    cancelTheSession();
    expect(Message::query()->where('status', MessageStatus::PREPARED)->count())->toBe(0);

    // This time the guardian hears it is back, so a new cancellation is news again.
    bringTheSessionBack();
    $tell();
    cancelTheSession();

    expect(Message::query()->orderBy('id')->get()->map(fn (Message $message) => $message->news)->all())->toBe([
        ChangeNews::SESSION_CANCELLED,
        ChangeNews::SESSION_RESTORED,
        ChangeNews::SESSION_CANCELLED,
    ]);
});

test('a session cancelled, brought back and then postponed tells the new date', function () {
    groupChild('Omar', groupParent());
    cancelTheSession();
    Message::query()->sole()->update(['status' => MessageStatus::SENT_MARKED]);
    bringTheSessionBack();

    postponeTheSession()->assertSessionHasNoErrors();

    $ready = Message::query()->where('status', MessageStatus::PREPARED)->sole();

    expect($ready->news)->toBe(ChangeNews::SESSION_POSTPONED)
        ->and($ready->body)->toContain('28/12/2026');
});

test('a new date for a cancelled session is told to every guardian', function () {
    $told = groupParent();
    groupChild('Omar', $told, groupParent());
    cancelTheSession();
    Message::query()->where('guardian_id', $told->id)->sole()->update(['status' => MessageStatus::SENT_MARKED]);

    postponeTheSession()->assertSessionHasNoErrors()->assertRedirect(route('sessions.messages.index', $this->session));

    $ready = Message::query()->where('status', MessageStatus::PREPARED)->get();

    expect($ready)->toHaveCount(2)
        ->and($ready->map(fn (Message $message) => $message->news)->unique()->all())->toBe([ChangeNews::SESSION_POSTPONED])
        ->and($ready[0]->body)->toContain('28/12/2026')->toContain('11:30 صباحًا');
});

test('a new date given after the cancelled day goes to the students of the new date', function () {
    $left = groupChild('Left', groupParent());
    Enrollment::query()->where('student_id', $left->id)->firstOrFail()->update(['ended_at' => '2026-12-26']);
    $here = groupParent();
    groupChild('Omar', $here);
    $this->session->update(['status' => SessionStatus::CANCELLED]);
    $this->travelTo('2026-12-27 10:00:00');

    postponeTheSession()->assertSessionHasNoErrors();

    expect(Message::query()->sole()->guardian_id)->toBe($here->id);
});

test('moving or cancelling the makeup itself is told too', function () {
    groupChild('Omar', groupParent());
    postponeTheSession();
    $makeup = ClassSession::query()->where('rescheduled_from_id', $this->session->id)->sole();

    $this->patch(route('groups.sessions.postpone', [$this->group, $makeup]), ['date' => '2026-12-30', 'start_time' => '12:00', 'end_time' => '13:00'])
        ->assertSessionHasNoErrors();
    expect(Message::query()->where('class_session_id', $makeup->id)->sole()->body)->toContain('28/12/2026')->toContain('30/12/2026');

    $last = ClassSession::query()->where('rescheduled_from_id', $makeup->id)->sole();
    cancelTheSession($last);
    expect(Message::query()->where('class_session_id', $last->id)->sole()->body)->toContain('30/12/2026')->toContain('اتلغت');
});

test('an extra session is told to every guardian with its date and time', function () {
    groupChild('Omar', groupParent(), groupParent());

    addAnExtraSession()->assertSessionHasNoErrors()->assertRedirect(route('messages.index', ['type' => 'session_change']));

    $messages = Message::query()->get();

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->news)->toBe(ChangeNews::SESSION_ADDED)
        ->and($messages[0]->body)->toContain('حصة إضافية')
        ->toContain('25/12/2026')
        ->toContain('6:00 مساءً')
        ->not->toContain('{');
});

test('an extra session cancelled before anyone heard of it sends nothing, and is told when it is added again', function () {
    groupChild('Omar', groupParent());
    addAnExtraSession();
    $extra = ClassSession::query()->whereDate('date', '2026-12-25')->sole();

    cancelTheSession($extra);
    expect(Message::query()->count())->toBe(0);

    addAnExtraSession();
    expect(Message::query()->sole()->news)->toBe(ChangeNews::SESSION_ADDED);
});

test('an extra session the guardians know about is told when it is cancelled and when it is back', function () {
    groupChild('Omar', groupParent());
    $tell = fn () => Message::query()->where('status', MessageStatus::PREPARED)->sole()->update(['status' => MessageStatus::SENT_MARKED]);
    addAnExtraSession();
    $tell();
    cancelTheSession(ClassSession::query()->whereDate('date', '2026-12-25')->sole());
    $tell();

    addAnExtraSession();

    expect(Message::query()->orderBy('id')->get()->map(fn (Message $message) => $message->news)->all())->toBe([
        ChangeNews::SESSION_ADDED,
        ChangeNews::SESSION_CANCELLED,
        ChangeNews::SESSION_ADDED,
    ]);
});

test('one message can be rewritten and put back to the standard text', function () {
    groupChild('Omar', groupParent());
    postponeTheSession();
    $message = Message::query()->sole();
    $original = $message->body;

    $this->patch(route('messages.body.update', $message), ['body' => 'Special text'])->assertSessionHasNoErrors();
    expect($message->fresh()->body)->toBe('Special text');

    $this->delete(route('messages.body.destroy', $message));
    expect($message->fresh()->body)->toBe($original)
        ->and($message->fresh()->body_edited)->toBeFalse();
});

test('the messages show on the session page and in the log under their own type', function () {
    groupChild('Omar', groupParent());
    cancelTheSession();

    $this->get(route('sessions.messages.index', $this->session))->assertInertia(fn (Assert $page) => $page
        ->has('messages', 1)
        ->where('messages.0.type', 'session_change')
        ->where('session.status', 'cancelled'));
    $this->get(route('messages.index', ['type' => 'session_change']))->assertInertia(fn (Assert $page) => $page->has('messages.data', 1));
    $this->get(route('messages.index', ['type' => 'absence']))->assertInertia(fn (Assert $page) => $page->has('messages.data', 0));
});

test('an assistant cancels a session and gets its messages too', function () {
    groupChild('Omar', groupParent());
    $this->actingAs(User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]));

    cancelTheSession()->assertRedirect(route('sessions.messages.index', $this->session));

    expect(Message::query()->count())->toBe(1);
});
