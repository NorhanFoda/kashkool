<?php

use App\Actions\Messages\PrepareAttendanceMessages;
use App\Enums\AttendanceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Attendance;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Ali']);
    $this->student = Student::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->student->guardians()->attach($this->guardian->id, ['is_primary' => true]);
});

function optOutTestMessage(Guardian $guardian, MessageStatus $status, MessageType $type = MessageType::ABSENCE): Message
{
    return Message::create([
        'student_id' => test()->student->id,
        'guardian_id' => $guardian->id,
        'type' => $type,
        'body' => 'text'.fake()->unique()->numerify('####'),
        'status' => $status,
    ]);
}

test('stopping the messages of a guardian records the date', function () {
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true])->assertRedirect();

    expect($this->guardian->fresh()->opted_out_at)->not->toBeNull();
});

test('the guardians page shows who stopped the messages', function () {
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    $this->get(route('guardians.index'))->assertInertia(fn (Assert $page) => $page
        ->where('guardians.data.0.opted_out', true));
});

test('stopping the messages skips everything not opened, of every type', function () {
    $absence = optOutTestMessage($this->guardian, MessageStatus::PREPARED);
    $reminder = optOutTestMessage($this->guardian, MessageStatus::PREPARED, MessageType::PAYMENT_REMINDER);
    $grade = optOutTestMessage($this->guardian, MessageStatus::PREPARED, MessageType::GRADE);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    expect($absence->fresh()->status)->toBe(MessageStatus::SKIPPED)
        ->and($reminder->fresh()->status)->toBe(MessageStatus::SKIPPED)
        ->and($grade->fresh()->status)->toBe(MessageStatus::SKIPPED);
});

test('opened and sent messages are history and stay as they are', function () {
    $opened = optOutTestMessage($this->guardian, MessageStatus::OPENED);
    $sent = optOutTestMessage($this->guardian, MessageStatus::SENT_MARKED);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    expect($opened->fresh()->status)->toBe(MessageStatus::OPENED)->and($sent->fresh()->status)->toBe(MessageStatus::SENT_MARKED);
});

test('the messages of other guardians are not touched', function () {
    $other = Guardian::factory()->create(['organization_id' => $this->owner->organization_id]);
    $this->student->guardians()->attach($other->id, ['is_primary' => false]);
    $message = optOutTestMessage($other, MessageStatus::PREPARED);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    expect($message->fresh()->status)->toBe(MessageStatus::PREPARED)->and($other->fresh()->opted_out_at)->toBeNull();
});

test('asking twice keeps the date of the first request', function () {
    $this->travelTo(now()->subDays(3));
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);
    $first = $this->guardian->fresh()->opted_out_at;

    $this->travelBack();
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    expect($this->guardian->fresh()->opted_out_at->equalTo($first))->toBeTrue();
});

test('turning the messages on again clears the date and keeps skipped messages as history', function () {
    $message = optOutTestMessage($this->guardian, MessageStatus::PREPARED);
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => false])->assertRedirect();

    expect($this->guardian->fresh()->opted_out_at)->toBeNull()->and($message->fresh()->status)->toBe(MessageStatus::SKIPPED);
});

test('after opting out, new attendance messages are skipped rows and after opting in they are prepared', function () {
    $group = Group::factory()->create(['organization_id' => $this->owner->organization_id]);
    $session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    Attendance::create(['class_session_id' => $session->id, 'student_id' => $this->student->id, 'status' => AttendanceStatus::ABSENT]);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true]);
    app(PrepareAttendanceMessages::class)->handle($session);

    expect(Message::query()->where('guardian_id', $this->guardian->id)->pluck('status')->all())->toBe([MessageStatus::SKIPPED]);

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => false]);
    Message::query()->delete();
    app(PrepareAttendanceMessages::class)->handle($session);

    expect(Message::query()->where('guardian_id', $this->guardian->id)->pluck('status')->all())->toBe([MessageStatus::PREPARED]);
});

test('the answer is required and must be true or false', function (mixed $value) {
    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => $value])->assertSessionHasErrors('opted_out');
})->with([null, 'maybe', 'x']);

test('a guardian of another center is not found', function () {
    $foreign = Guardian::factory()->create(['organization_id' => Organization::factory()->create()->id]);

    $this->patch(route('guardians.opt-out', $foreign), ['opted_out' => true])->assertNotFound();

    expect($foreign->fresh()->opted_out_at)->toBeNull();
});

test('guests cannot change it', function () {
    app('auth')->forgetGuards();

    $this->patch(route('guardians.opt-out', $this->guardian), ['opted_out' => true])->assertRedirect(route('login'));
});
