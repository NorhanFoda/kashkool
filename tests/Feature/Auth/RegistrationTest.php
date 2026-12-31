<?php

use App\Enums\OrganizationType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function registrationData(array $overrides = []): array
{
    return [
        'organization_name' => 'مركز النور',
        'organization_type' => OrganizationType::CENTER->value,
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '01012345678',
        'password' => 'password',
        'password_confirmation' => 'password',
        ...$overrides,
    ];
}

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), registrationData());

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration creates an organization with its owner', function () {
    $this->post(route('register.store'), registrationData());

    $organization = Organization::query()->sole();
    $owner = User::query()->sole();

    expect($organization->name)->toBe('مركز النور')
        ->and($organization->type)->toBe(OrganizationType::CENTER)
        ->and($organization->phone)->toBe('01012345678')
        ->and($owner->organization_id)->toBe($organization->id)
        ->and($owner->role)->toBe(UserRole::OWNER)
        ->and($owner->phone)->toBe('01012345678');
});

test('each registration gets its own organization', function () {
    $this->post(route('register.store'), registrationData());
    auth()->logout();
    $this->post(route('register.store'), registrationData([
        'organization_name' => 'مدرسة الأمل',
        'organization_type' => OrganizationType::SCHOOL->value,
        'email' => 'other@example.com',
    ]));

    $first = User::query()->where('email', 'test@example.com')->sole();
    $second = User::query()->where('email', 'other@example.com')->sole();

    expect(Organization::query()->count())->toBe(2)
        ->and($first->organization_id)->not->toBe($second->organization_id);
});

test('registration requires the organization fields', function (string $field) {
    $this->post(route('register.store'), registrationData([$field => '']))
        ->assertSessionHasErrors($field);

    $this->assertGuest();
    expect(Organization::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
})->with(['organization_name', 'organization_type', 'phone', 'name', 'email']);

test('registration rejects an unknown organization type', function () {
    $this->post(route('register.store'), registrationData(['organization_type' => 'university']))
        ->assertSessionHasErrors('organization_type');
});

test('registration rejects an invalid phone number', function (string $phone) {
    $this->post(route('register.store'), registrationData(['phone' => $phone]))
        ->assertSessionHasErrors('phone');
})->with(['abc', '12345', '0212345678', '010123456789']);

test('registration rejects a duplicate email without creating an organization', function () {
    User::factory()->create(['email' => 'test@example.com']);
    $organizations = Organization::query()->count();

    $this->post(route('register.store'), registrationData())
        ->assertSessionHasErrors('email');

    expect(Organization::query()->count())->toBe($organizations);
});

test('registration screen receives the organization types from the enum', function () {
    app()->setLocale('ar');

    $this->get(route('register'))->assertInertia(fn ($page) => $page
        ->component('auth/Register')
        ->where('organizationTypes', [
            ['value' => 'center', 'label' => 'مركز'],
            ['value' => 'school', 'label' => 'مدرسة'],
        ]));
});

test('validation messages are shown in arabic', function () {
    app()->setLocale('ar');

    $this->post(route('register.store'), registrationData(['phone' => 'abc']))
        ->assertSessionHasErrors(['phone' => 'رقم الموبايل لازم يكون رقماً مصرياً صحيحاً، مثال: 01012345678.']);
});

test('a new owner can open the dashboard right after registration', function () {
    Plan::factory()->default()->create();

    $this->post(route('register.store'), registrationData());

    $this->get(route('dashboard'))->assertOk();
});

test('the registration screen lists the active plans', function () {
    Plan::factory()->default()->create(['name' => 'Starter', 'price' => 20000, 'student_limit' => 50]);
    Plan::factory()->create(['name' => 'Pro', 'price' => 40000, 'student_limit' => null]);
    Plan::factory()->inactive()->create(['name' => 'Retired']);

    $this->get(route('register'))->assertInertia(fn ($page) => $page
        ->component('auth/Register')
        ->has('plans', 2)
        ->where('plans.0.name', 'Starter')
        ->where('plans.0.price', 200)
        ->where('plans.0.student_limit', 50)
        ->where('plans.0.is_default', true)
        ->where('plans.1.name', 'Pro')
        ->where('plans.1.student_limit', null));
});

test('registration starts a trial on the chosen plan for its trial days', function () {
    Plan::factory()->default()->create(['name' => 'Starter', 'trial_days' => 14]);
    $pro = Plan::factory()->create(['name' => 'Pro', 'trial_days' => 30, 'price' => 40000]);

    $this->post(route('register.store'), registrationData(['plan_id' => (string) $pro->id]));

    $trial = Subscription::query()->withoutGlobalScopes()->sole();

    expect($trial->organization_id)->toBe(Organization::query()->sole()->id)
        ->and($trial->plan_id)->toBe($pro->id)
        ->and($trial->status)->toBe(SubscriptionStatus::TRIAL)
        ->and($trial->price)->toBe(0)
        ->and($trial->billing_day)->toBeNull()
        ->and($trial->starts_at->toDateString())->toBe(today()->toDateString())
        ->and($trial->ends_at->toDateString())->toBe(today()->addDays(30)->toDateString());
});

test('registration without a chosen plan uses the default plan', function () {
    $default = Plan::factory()->default()->create(['trial_days' => 7]);
    Plan::factory()->create();

    $this->post(route('register.store'), registrationData());

    $trial = Subscription::query()->withoutGlobalScopes()->sole();

    expect($trial->plan_id)->toBe($default->id)
        ->and($trial->ends_at->toDateString())->toBe(today()->addDays(7)->toDateString());
});

test('registration refuses an inactive or unknown plan and creates nothing', function (string $kind) {
    $plan = Plan::factory()->default()->create();
    $inactive = Plan::factory()->inactive()->create();
    $planId = $kind === 'inactive' ? $inactive->id : $plan->id + 999;

    $this->post(route('register.store'), registrationData(['plan_id' => (string) $planId]))
        ->assertSessionHasErrors('plan_id');

    $this->assertGuest();
    expect(Organization::query()->count())->toBe(0)
        ->and(Subscription::query()->withoutGlobalScopes()->count())->toBe(0);
})->with(['inactive', 'unknown']);

test('a new center on a trial sees the banner data right after registering', function () {
    Plan::factory()->default()->create(['name' => 'Starter', 'trial_days' => 14]);

    $this->post(route('register.store'), registrationData());

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('subscription.trial.plan_name', 'Starter')
        ->where('subscription.trial.days', 14)
        ->where('subscription.trial.days_left', 14));
});
