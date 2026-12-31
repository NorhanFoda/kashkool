<?php

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Owner']);
    $this->actingAs($this->owner);
});

function teamTestInput(array $overrides = []): array
{
    return [
        'name' => 'Salma',
        'email' => 'salma@example.com',
        'phone' => '01012345678',
        'password' => 'a-Strong-pass-1',
        'password_confirmation' => 'a-Strong-pass-1',
        ...$overrides,
    ];
}

test('the owner sees the team of the center only, owner first', function () {
    User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Amal']);
    User::factory()->assistant()->create(['name' => 'Stranger']);

    $this->get(route('team.index'))->assertInertia(fn (Assert $page) => $page
        ->component('team/Index')
        ->has('members', 2)
        ->where('members.0.role', 'owner')
        ->where('members.0.can_remove', false)
        ->where('members.1.name', 'Amal')
        ->where('members.1.role_label', UserRole::ASSISTANT->label())
        ->where('members.1.can_remove', true));
});

test('the owner adds an assistant of the same center who can log in', function () {
    $this->post(route('team.store'), teamTestInput())->assertRedirect(route('team.index'))->assertSessionHasNoErrors();

    $assistant = User::query()->where('email', 'salma@example.com')->sole();

    expect($assistant->role)->toBe(UserRole::ASSISTANT)
        ->and($assistant->organization_id)->toBe($this->owner->organization_id)
        ->and(Hash::check('a-Strong-pass-1', $assistant->password))->toBeTrue();
});

test('an assistant needs a valid name, email, phone and a confirmed password', function (array $overrides, string $field) {
    $this->post(route('team.store'), teamTestInput($overrides))->assertSessionHasErrors($field);

    expect(User::query()->where('role', UserRole::ASSISTANT)->count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'nope'], 'email'],
    'bad phone' => [['phone' => '12345'], 'phone'],
    'short password' => [['password' => 'a', 'password_confirmation' => 'a'], 'password'],
    'password not confirmed' => [['password_confirmation' => 'different'], 'password'],
]);

test('an email already used by anyone cannot be used again', function () {
    $this->post(route('team.store'), teamTestInput(['email' => $this->owner->email]))->assertSessionHasErrors('email');
});

test('the owner removes an assistant', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);

    $this->delete(route('team.destroy', $assistant->id))->assertRedirect(route('team.index'));

    expect(User::query()->whereKey($assistant->id)->exists())->toBeFalse();
});

test('an owner, yourself and people of another center cannot be removed this way', function () {
    $stranger = User::factory()->assistant()->create();
    $otherOwner = User::factory()->create(['organization_id' => $this->owner->organization_id]);

    $this->delete(route('team.destroy', $stranger->id))->assertNotFound();
    $this->delete(route('team.destroy', $otherOwner->id))->assertNotFound();
    $this->delete(route('team.destroy', $this->owner->id))->assertNotFound();

    expect(User::query()->whereKey([$stranger->id, $otherOwner->id, $this->owner->id])->count())->toBe(3);
});

test('an assistant cannot see or change the team', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);
    $this->actingAs($assistant);

    $this->get(route('team.index'))->assertForbidden();
    $this->post(route('team.store'), teamTestInput())->assertForbidden();
    $this->delete(route('team.destroy', $assistant->id))->assertForbidden();

    expect(User::query()->where('email', 'salma@example.com')->exists())->toBeFalse();
});

test('guests are sent to log in', function () {
    app('auth')->forgetGuards();

    $this->get(route('team.index'))->assertRedirect(route('login'));
});

test('an assistant sees no money on the dashboard and cannot open the owner screens', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);
    $this->actingAs($assistant);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('canSeeMoney', false)
        ->where('collected', null)
        ->where('overdue', null)
        ->has('sessions'));

    $this->get(route('reports.index'))->assertForbidden();
    $this->post(route('reports.messages.store'))->assertForbidden();
    $this->get(route('notifications.edit'))->assertForbidden();
});

test('an assistant still does the daily work', function () {
    $assistant = User::factory()->assistant()->create(['organization_id' => $this->owner->organization_id]);
    $this->actingAs($assistant);

    foreach (['sessions.index', 'students.index', 'guardians.index', 'charges.index', 'overdue.index', 'messages.index', 'exams.index', 'groups.index'] as $name) {
        $this->get(route($name))->assertOk();
    }
});

test('the owner dashboard still shows the money', function () {
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('canSeeMoney', true)
        ->where('collected', 0)
        ->where('overdue.total', 0));
});

test('a stranger center keeps its own team', function () {
    $other = User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]);
    $this->actingAs($other);

    $this->get(route('team.index'))->assertInertia(fn (Assert $page) => $page->has('members', 1));
});
