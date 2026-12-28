<?php

use App\Enums\AttendanceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Attendance;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);

    $this->student = Student::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Omar']);
    $guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => Guardian::toE164('01012345678')]);
    $this->student->guardians()->attach($guardian->id, ['is_primary' => true]);
    Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'status' => AttendanceStatus::ABSENT]);

    $this->post(route('sessions.messages.prepare', $this->session));
    $this->message = Message::query()->firstOrFail();
});

function editMessageBody(Message $message, string $body): TestResponse
{
    return test()->patch(route('messages.body.update', $message), ['body' => $body]);
}

function setBodyTestStatus(Message $message, string $status): TestResponse
{
    return test()->patch(route('messages.update', $message), ['status' => $status]);
}

test('one message can be rewritten without touching the center template', function () {
    editMessageBody($this->message, "Special text\r\nfor this parent")->assertSessionHasNoErrors();

    $message = $this->message->fresh();

    expect($message->body)->toBe("Special text\nfor this parent")
        ->and($message->body_edited)->toBeTrue()
        ->and($this->owner->organization->fresh()->messageTemplate(MessageType::ABSENCE))
        ->toBe($this->owner->organization::defaultTemplate(MessageType::ABSENCE))
        ->and($message->whatsappUrl())->toContain(rawurlencode('Special text'));
});

test('an edited message keeps its text when the messages are prepared again', function () {
    editMessageBody($this->message, 'Special text');

    $this->post(route('sessions.messages.prepare', $this->session));

    expect($this->message->fresh()->body)->toBe('Special text');
});

test('an opened message can still be edited, a sent or skipped one cannot', function () {
    setBodyTestStatus($this->message, 'opened');
    editMessageBody($this->message, 'After opening')->assertSessionHasNoErrors();
    expect($this->message->fresh()->body)->toBe('After opening');

    setBodyTestStatus($this->message, 'sent_marked');
    editMessageBody($this->message, 'Too late');
    expect($this->message->fresh()->body)->toBe('After opening');

    $this->message->update(['status' => MessageStatus::SKIPPED]);
    editMessageBody($this->message, 'Skipped');
    expect($this->message->fresh()->body)->toBe('After opening');
});

test('the text is required and limited to 1000 characters', function () {
    editMessageBody($this->message, '')->assertSessionHasErrors('body');
    editMessageBody($this->message, str_repeat('a', 1001))->assertSessionHasErrors('body');

    expect($this->message->fresh()->body_edited)->toBeFalse();
});

test("another center's message cannot be edited", function () {
    $other = User::factory()->create();
    $guardian = Guardian::factory()->create(['organization_id' => $other->organization_id]);
    $foreign = new Message([
        'guardian_id' => $guardian->id,
        'type' => MessageType::ABSENCE,
        'body' => 'text',
        'status' => MessageStatus::PREPARED,
    ]);
    $foreign->organization_id = $other->organization_id;
    $foreign->save();

    editMessageBody($foreign, 'Hijack')->assertNotFound();
    expect($foreign->fresh()->body)->toBe('text');
});

test('the messages page tells which messages can be edited', function () {
    $this->get(route('sessions.messages.index', $this->session))->assertInertia(
        fn (Assert $page) => $page->where('messages.0.can_edit_body', true)->where('messages.0.body_edited', false),
    );

    editMessageBody($this->message, 'Special text');

    $this->get(route('sessions.messages.index', $this->session))->assertInertia(
        fn (Assert $page) => $page->where('messages.0.body_edited', true)->where('messages.0.body', 'Special text'),
    );
});

test('an edited message can be put back to the standard text', function () {
    $original = $this->message->body;
    editMessageBody($this->message, 'Special text');

    $this->delete(route('messages.body.destroy', $this->message))->assertSessionHasNoErrors();

    $message = $this->message->fresh();

    expect($message->body)->toBe($original)->and($message->body_edited)->toBeFalse();
});

test('resetting follows the current center template', function () {
    editMessageBody($this->message, 'Special text');
    $this->owner->organization->update(['settings' => ['notifications' => ['templates' => ['absence' => 'Hello {student}']]]]);

    $this->delete(route('messages.body.destroy', $this->message));

    expect($this->message->fresh()->body)->toBe('Hello Omar');
});

test('a sent message cannot be reset', function () {
    editMessageBody($this->message, 'Special text');
    $this->message->update(['status' => MessageStatus::SENT_MARKED]);

    $this->delete(route('messages.body.destroy', $this->message));

    expect($this->message->fresh()->body)->toBe('Special text');
});

test('the messages page lists every message with filters', function () {
    $other = Student::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Sara']);
    $other->guardians()->attach(Guardian::factory()->create(['organization_id' => $this->owner->organization_id])->id, ['is_primary' => true]);
    Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $other->id, 'status' => AttendanceStatus::LATE]);
    $this->post(route('sessions.messages.prepare', $this->session));

    $this->get(route('messages.index'))->assertInertia(
        fn (Assert $page) => $page->component('messages/Index')
            ->has('messages.data', 2)
            ->where('messages.data.0.session.group_name', 'Math')
            ->where('filters', ['status' => 'all', 'type' => 'all', 'q' => '', 'from' => null, 'to' => null]),
    );

    $this->get(route('messages.index', ['type' => 'lateness']))->assertInertia(
        fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.student_name', 'Sara'),
    );

    $this->get(route('messages.index', ['status' => 'sent_marked']))->assertInertia(
        fn (Assert $page) => $page->has('messages.data', 0),
    );

    $this->get(route('messages.index', ['status' => 'nonsense']))->assertInertia(
        fn (Assert $page) => $page->has('messages.data', 2)->where('filters.status', 'all'),
    );
});

test("the messages page never shows another center's messages", function () {
    $other = User::factory()->create();
    $foreign = new Message([
        'guardian_id' => Guardian::factory()->create(['organization_id' => $other->organization_id])->id,
        'type' => MessageType::ABSENCE,
        'body' => 'foreign',
        'status' => MessageStatus::PREPARED,
    ]);
    $foreign->organization_id = $other->organization_id;
    $foreign->save();

    $this->get(route('messages.index'))->assertInertia(fn (Assert $page) => $page->has('messages.data', 1));
});

test('one tap prepares the messages of every recent session with absent or late students', function () {
    expect(Message::query()->count())->toBe(1);

    $older = $this->session->group->classSessions()->create(['date' => today()->subDays(3)->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    $other = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $other->guardians()->attach(Guardian::factory()->create(['organization_id' => $this->owner->organization_id])->id, ['is_primary' => true]);
    Attendance::create(['class_session_id' => $older->id, 'student_id' => $other->id, 'status' => AttendanceStatus::LATE]);

    $old = $this->session->group->classSessions()->create(['date' => today()->subDays(60)->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    Attendance::create(['class_session_id' => $old->id, 'student_id' => $other->id, 'status' => AttendanceStatus::ABSENT]);

    $this->post(route('messages.prepare'))->assertRedirect(route('messages.index'));

    expect(Message::query()->count())->toBe(2)
        ->and(Message::query()->where('class_session_id', $old->id)->exists())->toBeFalse();
});
