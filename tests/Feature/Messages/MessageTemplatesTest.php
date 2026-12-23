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
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->session = $this->group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);

    $this->student = Student::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Omar']);
    $guardian = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => Guardian::toE164('01012345678')]);
    $this->student->guardians()->attach($guardian->id, ['is_primary' => true]);
    Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'status' => AttendanceStatus::ABSENT]);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function templatePayload(array $overrides = []): array
{
    return ['absence' => true, 'lateness' => true, ...$overrides];
}

test('the built-in text is used until the owner writes one', function () {
    $organization = $this->owner->organization;

    expect($organization->messageTemplate(MessageType::ABSENCE))->toBe($organization::defaultTemplate(MessageType::ABSENCE))
        ->and($organization->messageTemplate(MessageType::ABSENCE))->toContain('{student}');
});

test('a custom text is used for new messages with its placeholders filled in', function () {
    $this->patch(route('notifications.update'), templatePayload(['absence_template' => "مرحبا، {student} غاب عن {group} يوم {day} {date}.\n{center}"]))
        ->assertSessionHasNoErrors();

    $this->post(route('sessions.messages.prepare', $this->session));

    $body = Message::firstOrFail()->body;

    expect($body)->toStartWith('مرحبا، Omar غاب عن Math')
        ->and($body)->toContain($this->session->date->format('d/m/Y'))
        ->and($body)->toContain($this->owner->organization->name)
        ->and($body)->not->toContain('{');
});

test('each type has its own text', function () {
    $this->patch(route('notifications.update'), templatePayload(['lateness_template' => 'Late: {student}']));

    $this->post(route('sessions.messages.prepare', $this->session));

    expect(Message::firstOrFail()->body)->toContain('Omar')->and(Message::firstOrFail()->body)->not->toContain('Late:');
});

test('a text equal to the built-in one is not stored, and an empty one resets to it', function () {
    $default = $this->owner->organization::defaultTemplate(MessageType::ABSENCE);

    $this->patch(route('notifications.update'), templatePayload(['absence_template' => $default]));
    expect($this->owner->organization->fresh()->settings)->toBe(['notifications' => ['absence' => true, 'lateness' => true]]);

    $this->patch(route('notifications.update'), templatePayload(['absence_template' => 'custom {student}']));
    expect($this->owner->organization->fresh()->messageTemplate(MessageType::ABSENCE))->toBe('custom {student}');

    $this->patch(route('notifications.update'), templatePayload(['absence_template' => '']));
    expect($this->owner->organization->fresh()->messageTemplate(MessageType::ABSENCE))->toBe($default)
        ->and($this->owner->organization->fresh()->settings)->toBe(['notifications' => ['absence' => true, 'lateness' => true]]);
});

test('line breaks are stored as plain new lines', function () {
    $this->patch(route('notifications.update'), templatePayload(['absence_template' => "one {student}\r\ntwo"]));

    expect($this->owner->organization->fresh()->messageTemplate(MessageType::ABSENCE))->toBe("one {student}\ntwo");
});

test('a text with an unknown placeholder is rejected', function () {
    $this->patch(route('notifications.update'), templatePayload(['absence_template' => 'Hello {name} and {student}']))
        ->assertSessionHasErrors('absence_template');

    expect($this->owner->organization->fresh()->settings)->toBeNull();
});

test('a text longer than 1000 characters is rejected', function () {
    $this->patch(route('notifications.update'), templatePayload(['lateness_template' => str_repeat('a', 1001)]))
        ->assertSessionHasErrors('lateness_template');
});

test('a message nobody opened follows the new text, but an opened or sent one does not', function () {
    $this->post(route('sessions.messages.prepare', $this->session));
    $original = Message::firstOrFail()->body;

    $this->patch(route('notifications.update'), templatePayload(['absence_template' => 'New text for {student}']));
    $this->post(route('sessions.messages.prepare', $this->session));

    expect(Message::count())->toBe(1)->and(Message::firstOrFail()->body)->toBe('New text for Omar');

    Message::firstOrFail()->update(['status' => MessageStatus::OPENED]);
    $this->patch(route('notifications.update'), templatePayload(['absence_template' => 'Newer text']));
    $this->post(route('sessions.messages.prepare', $this->session));

    expect(Message::firstOrFail()->body)->toBe('New text for Omar')->and($original)->not->toBe('New text for Omar');
});

test('the settings page gives the text in use, the built-in text and the placeholders', function () {
    $this->patch(route('notifications.update'), templatePayload(['lateness_template' => 'Late {student}']));

    $this->get(route('notifications.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('templates.templates.lateness', 'Late {student}')
            ->where('templates.templates.absence', fn ($text) => str_contains($text, '{student}'))
            ->where('templates.defaults.lateness', fn ($text) => str_contains($text, '{student}') && $text !== 'Late {student}')
            ->has('templates.placeholders', 5)
            ->where('templates.placeholders.0.key', '{student}')
            ->where('templates.placeholders.4.sample', $this->owner->organization->name));
});

test('another organization keeps its own text', function () {
    $other = User::factory()->create();

    $this->patch(route('notifications.update'), templatePayload(['absence_template' => 'Mine {student}']));

    expect($other->organization->fresh()->messageTemplate(MessageType::ABSENCE))->toContain('{center}');
});
