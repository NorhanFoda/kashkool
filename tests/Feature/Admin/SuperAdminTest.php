<?php

use App\Actions\Admin\CreateSuperAdmin;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the super admin enters the administration', function () {
    User::factory()->count(2)->create();
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/Index')
        ->where('counts.organizations', Organization::query()->count())
        ->where('counts.owners', 2));
});

test('owners, assistants and guests cannot enter the administration', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)->get(route('admin.index'))->assertForbidden();
    $this->actingAs(User::factory()->assistant()->create(['organization_id' => $owner->organization_id]))
        ->get(route('admin.index'))->assertForbidden();

    app('auth')->forgetGuards();
    $this->get(route('admin.index'))->assertRedirect(route('login'));
});

test('the super admin is sent from the center screens to the administration', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('dashboard'))->assertRedirect(route('admin.index'));
    $this->get(route('groups.index'))->assertRedirect(route('admin.index'));
    $this->get(route('team.index'))->assertRedirect(route('admin.index'));
});

test('the tenant scope does not restrict the super admin but still restricts owners', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    // Factories create a new organization unless one is given, so each group is tied to its owner's center.
    Group::factory()->create(['organization_id' => $first->organization_id]);
    Group::factory()->create(['organization_id' => $second->organization_id]);

    $this->actingAs($first);
    expect(Group::query()->count())->toBe(1);

    $this->actingAs(User::factory()->superAdmin()->create());
    expect(Group::query()->count())->toBe(2);
});

test('the sign-up form can never create a super admin', function () {
    $this->post(route('register.store'), [
        'organization_name' => 'Center',
        'organization_type' => 'center',
        'name' => 'Hacker',
        'phone' => '01012345678',
        'email' => 'hacker@example.com',
        'password' => 'a-Strong-pass-1',
        'password_confirmation' => 'a-Strong-pass-1',
        'role' => 'super_admin',
    ]);

    $user = User::query()->where('email', 'hacker@example.com')->first();

    expect($user?->role)->toBe(UserRole::OWNER)
        ->and($user->organization_id)->not->toBeNull();
});

test('the action creates a super admin without an organization', function () {
    $admin = app(CreateSuperAdmin::class)->handle('Boss', 'boss@example.com', 'a-Strong-pass-1');

    expect($admin->role)->toBe(UserRole::SUPER_ADMIN)
        ->and($admin->organization_id)->toBeNull()
        ->and($admin->isSuperAdmin())->toBeTrue();
});

test('the console command creates the account', function () {
    $this->artisan('admin:create', ['--name' => 'Boss', '--email' => 'boss@example.com'])
        ->expectsQuestion('كلمة المرور', 'a-Strong-pass-1')
        ->expectsOutputToContain('boss@example.com')
        ->assertSuccessful();

    expect(User::query()->where('email', 'boss@example.com')->sole()->role)->toBe(UserRole::SUPER_ADMIN);
});

test('the console command refuses a weak password or a used email', function () {
    $this->artisan('admin:create', ['--name' => 'Boss', '--email' => 'boss@example.com'])
        ->expectsQuestion('كلمة المرور', 'a')
        ->assertFailed();

    $taken = User::factory()->create();
    $this->artisan('admin:create', ['--name' => 'Boss', '--email' => $taken->email])
        ->expectsQuestion('كلمة المرور', 'a-Strong-pass-1')
        ->assertFailed();

    expect(User::query()->where('role', UserRole::SUPER_ADMIN)->count())->toBe(0);
});

test('a super admin can sign in at the normal login page and lands in the administration', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect();

    $this->get(route('dashboard'))->assertRedirect(route('admin.index'));
});
