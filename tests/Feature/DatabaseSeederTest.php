<?php

use App\Enums\UserRole;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

test('the seeder creates a demo center with an owner, an assistant and groups with sessions', function () {
    $this->seed();

    $owner = User::query()->where('email', 'owner@kashkool.test')->sole();

    expect($owner->role)->toBe(UserRole::OWNER)
        ->and(Hash::check('password', $owner->password))->toBeTrue()
        ->and(Organization::query()->sole()->id)->toBe($owner->organization_id)
        ->and(User::query()->where('email', 'assistant@kashkool.test')->sole()->organization_id)->toBe($owner->organization_id);

    Auth::setUser($owner);

    expect(Group::count())->toBe(3)
        ->and(ClassSession::count())->toBeGreaterThan(0)
        ->and(Group::query()->get()->every(fn (Group $group): bool => $group->organization_id === $owner->organization_id))->toBeTrue();
});

test('the seeder creates a super admin without an organization', function () {
    $this->seed();

    $admin = User::query()->where('email', SuperAdminSeeder::EMAIL)->sole();

    expect($admin->role)->toBe(UserRole::SUPER_ADMIN)
        ->and($admin->organization_id)->toBeNull()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

test('running the seeder twice does not duplicate anything', function () {
    $this->seed();
    $this->seed();

    expect(User::count())->toBe(3)
        ->and(Organization::count())->toBe(1);
});

test('the seeder creates no accounts in production', function () {
    app()->detectEnvironment(fn () => 'production');

    // Called directly: the db:seed command itself refuses to run in production without confirmation.
    (new DatabaseSeeder)->run();

    expect(User::count())->toBe(0);
});
