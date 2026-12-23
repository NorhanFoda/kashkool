<?php

use App\Enums\MessageType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

test('every type is on until the owner switches it off', function () {
    $organization = $this->owner->organization;

    expect($organization->notificationEnabled(MessageType::ABSENCE))->toBeTrue()
        ->and($organization->notificationEnabled(MessageType::LATENESS))->toBeTrue()
        ->and($organization->notificationEnabled(MessageType::GRADE))->toBeTrue();
});

test('the owner sees the current toggles', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['lateness' => false]]]);

    $this->get(route('notifications.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Notifications')
            ->where('notifications', ['absence' => true, 'lateness' => false]));
});

test('the owner switches the types on and off', function () {
    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => true])
        ->assertRedirect(route('notifications.edit'))
        ->assertSessionHasNoErrors();

    $organization = $this->owner->organization->fresh();

    expect($organization->notificationEnabled(MessageType::ABSENCE))->toBeFalse()
        ->and($organization->notificationEnabled(MessageType::LATENESS))->toBeTrue();

    $this->patch(route('notifications.update'), ['absence' => true, 'lateness' => false]);

    expect($this->owner->organization->fresh()->notificationSettings())->toBe(['absence' => true, 'lateness' => false]);
});

test('other settings are kept when the toggles change', function () {
    $this->owner->organization->update(['settings' => ['reminders' => ['before_days' => 3]]]);

    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => false]);

    expect($this->owner->organization->fresh()->settings)->toBe([
        'reminders' => ['before_days' => 3],
        'notifications' => ['absence' => false, 'lateness' => false],
    ]);
});

test('both toggles are required booleans', function () {
    $this->patch(route('notifications.update'), [])->assertSessionHasErrors(['absence', 'lateness']);
    $this->patch(route('notifications.update'), ['absence' => 'maybe', 'lateness' => true])->assertSessionHasErrors('absence');
});

test('an assistant can neither see nor change the settings', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);
    $this->actingAs($assistant);

    $this->get(route('notifications.edit'))->assertForbidden();
    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => false])->assertForbidden();

    expect($this->owner->organization->fresh()->notificationEnabled(MessageType::ABSENCE))->toBeTrue();
});

test('one organization cannot change another one', function () {
    $other = User::factory()->create();

    $this->patch(route('notifications.update'), ['absence' => false, 'lateness' => false]);

    expect($other->organization->fresh()->notificationEnabled(MessageType::ABSENCE))->toBeTrue();
});

test('guests are sent to login', function () {
    auth()->logout();

    $this->get(route('notifications.edit'))->assertRedirect(route('login'));
});
