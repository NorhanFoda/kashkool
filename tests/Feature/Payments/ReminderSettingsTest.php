<?php

use App\Actions\Messages\PreparePaymentReminders;
use App\Enums\MessageType;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

function reminderSettingsPayload(array $changes = []): array
{
    return [
        'absence' => true,
        'lateness' => true,
        'payment_reminder' => true,
        'reminder_before_days' => 3,
        'reminder_after_days' => 2,
        'payment_reminder_template' => '',
        ...$changes,
    ];
}

test('the settings page gives the reminder switch, intervals, text and placeholders', function () {
    $this->owner->organization->update(['settings' => ['reminders' => ['before_days' => 5, 'after_days' => 1], 'notifications' => ['payment_reminder' => false, 'templates' => ['payment_reminder' => 'Pay {student}']]]]);

    $this->get(route('notifications.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reminders.enabled', false)
            ->where('reminders.before_days', 5)
            ->where('reminders.after_days', 1)
            ->where('reminders.template', 'Pay {student}')
            ->where('reminders.default_template', fn ($text) => str_contains($text, '{amount}'))
            ->has('reminders.placeholders', 5)
            ->where('reminders.placeholders.2.key', '{amount}'));
});

test('the defaults are on, 3 days before and 2 days after', function () {
    $this->get(route('notifications.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reminders.enabled', true)
            ->where('reminders.before_days', 3)
            ->where('reminders.after_days', 2));
});

test('the owner changes the switch, the intervals and the text', function () {
    $this->patch(route('notifications.update'), reminderSettingsPayload([
        'payment_reminder' => false,
        'reminder_before_days' => 5,
        'reminder_after_days' => 7,
        'payment_reminder_template' => "Please pay {amount} for {student}\r\n{center}",
    ]))->assertRedirect(route('notifications.edit'))->assertSessionHasNoErrors();

    $organization = $this->owner->organization->fresh();

    expect($organization->notificationEnabled(MessageType::PAYMENT_REMINDER))->toBeFalse()
        ->and($organization->reminderDays())->toBe(['before' => 5, 'after' => 7])
        ->and($organization->messageTemplate(MessageType::PAYMENT_REMINDER))->toBe("Please pay {amount} for {student}\n{center}");
});

test('a text equal to the built-in one or empty is not stored', function () {
    $this->patch(route('notifications.update'), reminderSettingsPayload(['payment_reminder_template' => 'Mine']));
    $this->patch(route('notifications.update'), reminderSettingsPayload(['payment_reminder_template' => Organization::defaultTemplate(MessageType::PAYMENT_REMINDER)]));

    expect(data_get($this->owner->organization->fresh()->settings, 'notifications.templates.payment_reminder'))->toBeNull();
});

test('the other texts are kept when only the absence form is sent', function () {
    $this->patch(route('notifications.update'), reminderSettingsPayload(['reminder_before_days' => 6, 'payment_reminder_template' => 'Mine {student}']));
    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => true])->assertSessionHasNoErrors();

    $organization = $this->owner->organization->fresh();

    expect($organization->reminderDays()['before'])->toBe(6)
        ->and($organization->messageTemplate(MessageType::PAYMENT_REMINDER))->toBe('Mine {student}')
        ->and($organization->notificationEnabled(MessageType::ABSENCE))->toBeFalse();
});

test('the reminder fields are validated', function (array $changes, string $field) {
    $this->patch(route('notifications.update'), reminderSettingsPayload($changes))->assertSessionHasErrors($field);
})->with([
    'negative before' => [['reminder_before_days' => -1], 'reminder_before_days'],
    'too many before' => [['reminder_before_days' => 15], 'reminder_before_days'],
    'too many after' => [['reminder_after_days' => 31], 'reminder_after_days'],
    'text before' => [['reminder_after_days' => 'abc'], 'reminder_after_days'],
    'unknown placeholder' => [['payment_reminder_template' => 'Hi {day}'], 'payment_reminder_template'],
    'too long' => [['payment_reminder_template' => str_repeat('a', 1001)], 'payment_reminder_template'],
]);

test('the new intervals decide when reminders are prepared', function () {
    $this->patch(route('notifications.update'), reminderSettingsPayload(['reminder_before_days' => 7, 'reminder_after_days' => 0]));

    expect($this->owner->organization->fresh()->reminderDays())->toBe(['before' => 7, 'after' => 0])
        ->and(app(PreparePaymentReminders::class)->handle())->toBe(0);
});

test('an assistant cannot change the reminder settings', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);
    $this->actingAs($assistant);

    $this->patch(route('notifications.update'), reminderSettingsPayload())->assertForbidden();
});
