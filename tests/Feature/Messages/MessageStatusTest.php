<?php

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    $student = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->message = Message::create([
        'guardian_id' => $this->guardian->id,
        'student_id' => $student->id,
        'class_session_id' => $session->id,
        'type' => MessageType::ABSENCE,
        'body' => 'text',
        'status' => MessageStatus::PREPARED,
    ]);
});

function setMessageStatus(Message $message, string $status): TestResponse
{
    return test()->patch(route('messages.update', $message), ['status' => $status]);
}

test('opening whatsapp marks the message as opened', function () {
    setMessageStatus($this->message, 'opened')->assertRedirect();

    expect($this->message->fresh()->status)->toBe(MessageStatus::OPENED)->and($this->message->fresh()->sent_at)->toBeNull();
});

test('confirming the send stores the time, also straight from prepared', function () {
    setMessageStatus($this->message, 'opened');
    setMessageStatus($this->message, 'sent_marked')->assertSessionHasNoErrors();

    expect($this->message->fresh()->status)->toBe(MessageStatus::SENT_MARKED)->and($this->message->fresh()->sent_at)->not->toBeNull();

    $other = Message::create([
        'guardian_id' => $this->guardian->id,
        'type' => MessageType::LATENESS,
        'body' => 'text',
        'status' => MessageStatus::PREPARED,
    ]);

    setMessageStatus($other, 'sent_marked');

    expect($other->fresh()->status)->toBe(MessageStatus::SENT_MARKED);
});

test('a sent message cannot go back to opened', function () {
    setMessageStatus($this->message, 'sent_marked');
    $sentAt = $this->message->fresh()->sent_at;

    setMessageStatus($this->message, 'opened');

    expect($this->message->fresh()->status)->toBe(MessageStatus::SENT_MARKED)->and($this->message->fresh()->sent_at->equalTo($sentAt))->toBeTrue();
});

test('opening twice changes nothing', function () {
    setMessageStatus($this->message, 'opened');
    setMessageStatus($this->message, 'opened');

    expect($this->message->fresh()->status)->toBe(MessageStatus::OPENED);
});

test('a guardian who opted out after preparation is skipped instead', function () {
    $this->guardian->update(['opted_out_at' => now()]);

    setMessageStatus($this->message, 'opened')->assertRedirect();

    expect($this->message->fresh()->status)->toBe(MessageStatus::SKIPPED);
});

test('a skipped message cannot be opened', function () {
    $this->message->update(['status' => MessageStatus::SKIPPED]);

    setMessageStatus($this->message, 'opened');

    expect($this->message->fresh()->status)->toBe(MessageStatus::SKIPPED);
});

test('only opened and sent_marked are accepted', function () {
    setMessageStatus($this->message, 'failed')->assertSessionHasErrors('status');
    setMessageStatus($this->message, 'nonsense')->assertSessionHasErrors('status');
    $this->patch(route('messages.update', $this->message), [])->assertSessionHasErrors('status');

    expect($this->message->fresh()->status)->toBe(MessageStatus::PREPARED);
});

test('a message of another organization is not found', function () {
    $foreignGuardian = Guardian::factory()->create();
    $foreign = new Message(['guardian_id' => $foreignGuardian->id, 'type' => MessageType::ABSENCE, 'body' => 'x', 'status' => MessageStatus::PREPARED]);
    $foreign->organization_id = $foreignGuardian->organization_id;
    $foreign->save();

    setMessageStatus($foreign, 'opened')->assertNotFound();
});

test('guests are sent to login', function () {
    auth()->logout();

    setMessageStatus($this->message, 'opened')->assertRedirect(route('login'));
});
