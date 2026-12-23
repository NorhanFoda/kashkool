<?php

use App\Enums\AttendanceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->session = $this->group->classSessions()->create([
        'date' => today()->toDateString(),
        'start_time' => '16:00:00',
        'end_time' => '17:00:00',
    ]);
});

/**
 * A student with the given guardians (name => local phone) and a recorded attendance for the session.
 *
 * @param  array<string, string>  $guardians
 */
function markedStudent(User $owner, ClassSession $session, string $name, AttendanceStatus $status, array $guardians = ['Dad' => '01012345678']): Student
{
    $student = Student::factory()->create(['organization_id' => $owner->organization_id, 'name' => $name]);

    foreach ($guardians as $guardianName => $phone) {
        $guardian = Guardian::factory()->create([
            'organization_id' => $owner->organization_id,
            'name' => $guardianName,
            'phone' => Guardian::toE164($phone),
        ]);

        $student->guardians()->attach($guardian->id, ['is_primary' => true]);
    }

    Attendance::create(['class_session_id' => $session->id, 'student_id' => $student->id, 'status' => $status]);

    return $student;
}

function prepareMessagesUrl(ClassSession $session): string
{
    return route('sessions.messages.prepare', $session);
}

test('an absent student gets one prepared message per guardian', function () {
    $student = markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT, ['Dad' => '01012345678', 'Mom' => '01123456789']);

    $this->post(prepareMessagesUrl($this->session))->assertRedirect(route('sessions.messages.index', $this->session));

    expect(Message::count())->toBe(2);

    $message = Message::where('student_id', $student->id)->first();

    expect($message->type)->toBe(MessageType::ABSENCE)
        ->and($message->status)->toBe(MessageStatus::PREPARED)
        ->and($message->class_session_id)->toBe($this->session->id)
        ->and($message->body)->toContain('Omar')
        ->and($message->body)->toContain('Math')
        ->and($message->body)->toContain($this->session->date->format('d/m/Y'))
        ->and($message->body)->toContain($this->owner->organization->name)
        ->and(Message::pluck('guardian_id')->unique())->toHaveCount(2);
});

test('a late student gets a lateness message', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::LATE);

    $this->post(prepareMessagesUrl($this->session));

    $message = Message::firstOrFail();

    expect($message->type)->toBe(MessageType::LATENESS)->and($message->body)->toContain('Omar');
});

test('present students get no message', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::PRESENT);

    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(0);
});

test('preparing twice does not duplicate the messages', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);

    $this->post(prepareMessagesUrl($this->session));
    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(1);
});

test('a changed attendance replaces the message that was never opened', function () {
    $student = markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));

    Attendance::where('student_id', $student->id)->firstOrFail()->update(['status' => AttendanceStatus::LATE]);
    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->type)->toBe(MessageType::LATENESS);

    Attendance::where('student_id', $student->id)->firstOrFail()->update(['status' => AttendanceStatus::PRESENT]);
    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(0);
});

test('a message that was already opened or sent is kept when the attendance changes', function () {
    $student = markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));
    Message::firstOrFail()->update(['status' => MessageStatus::SENT_MARKED, 'sent_at' => now()]);

    Attendance::where('student_id', $student->id)->firstOrFail()->update(['status' => AttendanceStatus::PRESENT]);
    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->status)->toBe(MessageStatus::SENT_MARKED);
});

test('a type that is switched off prepares nothing, and the other type still does', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['absence' => false]]]);
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    markedStudent($this->owner, $this->session, 'Sara', AttendanceStatus::LATE, ['Mom' => '01123456789']);

    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->type)->toBe(MessageType::LATENESS);
});

test('switching a type off removes its prepared messages on the next update', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));

    $this->owner->organization->update(['settings' => ['notifications' => ['absence' => false]]]);
    $this->post(prepareMessagesUrl($this->session));

    expect(Message::count())->toBe(0);
});

test('an opted-out guardian gets a skipped row and no message to send', function () {
    $student = markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT, ['Dad' => '01012345678', 'Mom' => '01123456789']);
    $student->guardians()->where('name', 'Mom')->firstOrFail()->update(['opted_out_at' => now()]);

    $this->post(prepareMessagesUrl($this->session));

    expect(Message::where('status', MessageStatus::PREPARED)->count())->toBe(1)
        ->and(Message::where('status', MessageStatus::SKIPPED)->count())->toBe(1);

    expect(Message::where('status', MessageStatus::SKIPPED)->firstOrFail()->guardian->name)->toBe('Mom');

    $this->get(route('sessions.messages.index', $this->session))
        ->assertInertia(fn (Assert $page) => $page
            ->has('messages', 2)
            ->where('messages', fn ($messages) => data_get(collect($messages)->first(fn ($message) => data_get($message, 'status') === 'skipped'), 'whatsapp_url') === null));
});

test('the whatsapp link opens the guardian number with the text prefilled', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));

    $message = Message::firstOrFail();

    $this->get(route('sessions.messages.index', $this->session))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.whatsapp_url', 'https://wa.me/201012345678?text='.rawurlencode($message->body))
            ->where('messages.0.student_name', 'Omar')
            ->where('messages.0.type', 'absence')
            ->where('notifications', ['absence' => true, 'lateness' => true]));
});

test('the messages page lists only the messages of that session', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));

    $other = $this->group->classSessions()->create([
        'date' => today()->subDay()->toDateString(),
        'start_time' => '16:00:00',
        'end_time' => '17:00:00',
    ]);

    $this->get(route('sessions.messages.index', $other))
        ->assertInertia(fn (Assert $page) => $page->component('sessions/Messages')->has('messages', 0));
});

test('the messages page reports the switched off types', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['lateness' => false]]]);

    $this->get(route('sessions.messages.index', $this->session))
        ->assertInertia(fn (Assert $page) => $page->where('notifications', ['absence' => true, 'lateness' => false]));
});

test('a session of another organization is not found', function () {
    $group = Group::factory()->create();
    $foreign = new ClassSession(['group_id' => $group->id, 'date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00']);
    $foreign->organization_id = $group->organization_id;
    $foreign->save();

    $this->get(route('sessions.messages.index', $foreign))->assertNotFound();
    $this->post(prepareMessagesUrl($foreign))->assertNotFound();
});

test('guests are sent to login', function () {
    auth()->logout();

    $this->get(route('sessions.messages.index', $this->session))->assertRedirect(route('login'));
    $this->post(prepareMessagesUrl($this->session))->assertRedirect(route('login'));
});

test('marking attendance prepares the messages without any extra step', function () {
    $student = markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::PRESENT);
    Attendance::query()->delete();
    $this->session->group->enrollments()->create(['student_id' => $student->id, 'started_at' => today()->subMonth()->toDateString()]);

    $this->put(route('sessions.attendance.update', [$this->session, $student]), ['status' => 'absent']);

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->type)->toBe(MessageType::ABSENCE);

    $this->put(route('sessions.attendance.update', [$this->session, $student]), ['status' => 'late']);

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->type)->toBe(MessageType::LATENESS);

    $this->put(route('sessions.attendance.update', [$this->session, $student]), ['status' => 'present']);

    expect(Message::count())->toBe(0);
});

test('saving the notification settings updates the messages that nobody opened', function () {
    markedStudent($this->owner, $this->session, 'Omar', AttendanceStatus::ABSENT);
    $this->post(prepareMessagesUrl($this->session));

    $this->patch(route('notifications.update'), ['absence' => true, 'lateness' => true, 'absence_template' => 'Hello {student}'])->assertSessionHasNoErrors();
    expect(Message::firstOrFail()->body)->toBe('Hello Omar');

    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => true])->assertSessionHasNoErrors();
    expect(Message::count())->toBe(0);
});
