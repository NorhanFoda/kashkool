<?php

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

/**
 * One message of a new student to a new guardian, created at the given moment.
 */
function logTestMessage(string $student, string $guardian, string $phone, string $createdAt = 'now', MessageType $type = MessageType::ABSENCE, MessageStatus $status = MessageStatus::PREPARED): Message
{
    $organization = test()->owner->organization_id;

    $message = Message::create([
        'student_id' => Student::factory()->create(['organization_id' => $organization, 'name' => $student])->id,
        // A phone belongs to one guardian of the center, so a second message to the same phone reuses them.
        'guardian_id' => Guardian::query()->firstOrCreate(
            ['phone' => Guardian::toE164($phone)],
            ['name' => $guardian, 'relation' => 'father'],
        )->id,
        'type' => $type,
        'body' => 'text',
        'status' => $status,
    ]);

    Message::query()->whereKey($message->id)->update(['created_at' => now()->modify($createdAt)]);

    return $message;
}

/**
 * @return list<string>
 */
function logTestStudents(array $query = []): array
{
    $names = [];

    test()->get(route('messages.index', $query))->assertInertia(function (Assert $page) use (&$names) {
        $names = collect($page->toArray()['props']['messages']['data'])->pluck('student_name')->all();

        return $page;
    });

    return $names;
}

test('the log shows who got the message, their phone, the type, the status and the time', function () {
    logTestMessage('Omar', 'Ali', '01012345678');

    $this->get(route('messages.index'))->assertInertia(fn (Assert $page) => $page
        ->component('messages/Index')
        ->has('messages.data', 1)
        ->where('messages.data.0.student_name', 'Omar')
        ->where('messages.data.0.guardian_name', 'Ali')
        ->where('messages.data.0.guardian_phone', '01012345678')
        ->where('messages.data.0.type', 'absence')
        ->where('messages.data.0.status', 'prepared')
        ->where('messages.data.0.created_at', now()->format('Y-m-d H:i'))
        ->where('filters.q', '')
        ->where('filters.from', null)
        ->where('filters.to', null));
});

test('the log is searched by guardian name', function () {
    logTestMessage('Omar', 'Hassan Ali', '01011111111');
    logTestMessage('Salma', 'Mona', '01022222222');

    expect(logTestStudents(['q' => 'hassan']))->toBe(['Omar']);
});

test('the log is searched by student name', function () {
    logTestMessage('Omar', 'Hassan', '01011111111');
    logTestMessage('Salma', 'Mona', '01022222222');

    expect(logTestStudents(['q' => 'Salma']))->toBe(['Salma']);
});

test('the log is searched by the phone as it is typed in Egypt', function (string $typed) {
    logTestMessage('Omar', 'Hassan', '01011111111');
    logTestMessage('Salma', 'Mona', '01022222222');

    expect(logTestStudents(['q' => $typed]))->toBe(['Salma']);
})->with(['01022222222', '1022222222', '2222']);

test('a search with percent or underscore signs matches them literally', function () {
    logTestMessage('Omar', 'Hassan', '01011111111');

    expect(logTestStudents(['q' => '%']))->toBe([])->and(logTestStudents(['q' => '_']))->toBe([]);
});

test('the log is narrowed by the day the message was prepared, both ends included', function () {
    logTestMessage('Old', 'A', '01011111111', '-10 days');
    logTestMessage('Edge from', 'B', '01022222222', '-5 days');
    logTestMessage('Middle', 'C', '01033333333', '-3 days');
    logTestMessage('Edge to', 'D', '01044444444', '-1 day');
    logTestMessage('Today', 'E', '01055555555');

    $from = today()->subDays(5)->toDateString();
    $to = today()->subDay()->toDateString();

    expect(logTestStudents(['from' => $from, 'to' => $to]))->toBe(['Edge to', 'Middle', 'Edge from'])
        ->and(logTestStudents(['from' => today()->toDateString()]))->toBe(['Today'])
        ->and(logTestStudents(['to' => today()->subDays(10)->toDateString()]))->toBe(['Old']);
});

test('search, dates, status and type work together', function () {
    logTestMessage('Omar', 'Ali', '01011111111', '-2 days', MessageType::ABSENCE, MessageStatus::SENT_MARKED);
    logTestMessage('Omar', 'Ali', '01011111111', '-2 days', MessageType::PAYMENT_REMINDER, MessageStatus::SENT_MARKED);
    logTestMessage('Omar', 'Ali', '01011111111', '-20 days', MessageType::ABSENCE, MessageStatus::SENT_MARKED);
    logTestMessage('Omar', 'Ali', '01011111111', '-2 days', MessageType::ABSENCE, MessageStatus::PREPARED);
    logTestMessage('Salma', 'Mona', '01022222222', '-2 days', MessageType::ABSENCE, MessageStatus::SENT_MARKED);

    $this->get(route('messages.index', [
        'q' => 'Omar',
        'from' => today()->subDays(3)->toDateString(),
        'status' => 'sent_marked',
        'type' => 'absence',
    ]))->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 1)
        ->where('messages.data.0.type', 'absence')
        ->where('messages.data.0.status', 'sent_marked')
        ->where('filters.q', 'Omar')
        ->where('filters.status', 'sent_marked'));
});

test('the filters stay in the page links', function () {
    foreach (range(1, 21) as $n) {
        logTestMessage('Omar '.$n, 'Ali', '01011111111');
    }

    $this->get(route('messages.index', ['q' => 'Omar']))->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 20)
        ->where('messages.meta.last_page', 2)
        ->where('messages.links.next', fn (string $url) => str_contains($url, 'q=Omar')));
});

test('an end date before the start date is refused', function () {
    $this->get(route('messages.index', ['from' => '2026-12-10', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
});

test('a date that is not a date is refused', function (string $field) {
    $this->get(route('messages.index', [$field => 'yesterday']))->assertSessionHasErrors($field);
})->with(['from', 'to']);

test('the log never shows another center', function () {
    logTestMessage('Mine', 'Ali', '01011111111');

    $this->actingAs(User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]));

    expect(logTestStudents())->toBe([])->and(logTestStudents(['q' => 'Mine']))->toBe([]);
});

test('guests cannot see the log', function () {
    app('auth')->forgetGuards();

    $this->get(route('messages.index'))->assertRedirect(route('login'));
});
