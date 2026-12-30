<?php

use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->superAdmin()->create());
});

function planTestInput(array $overrides = []): array
{
    return [
        'name' => 'Pro',
        'description' => 'For big centers',
        'price' => '250.50',
        'trial_days' => 14,
        'student_limit' => 100,
        'group_limit' => null,
        'is_active' => true,
        'is_default' => false,
        'sort_order' => 2,
        ...$overrides,
    ];
}

test('the plans are listed in order with prices in pounds', function () {
    Plan::factory()->default()->create(['name' => 'Second', 'sort_order' => 2, 'price' => 15050]);
    Plan::factory()->create(['name' => 'First', 'sort_order' => 1]);

    $this->get(route('admin.plans.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/plans/Index')
        ->where('plans.0.name', 'First')
        ->where('plans.1.name', 'Second')
        ->where('plans.1.price', 150.5)
        ->where('plans.1.is_default', true));
});

test('a plan is created with its price in piasters', function () {
    $this->post(route('admin.plans.store'), planTestInput())->assertRedirect(route('admin.plans.index'))->assertSessionHasNoErrors();

    $plan = Plan::query()->sole();

    expect($plan->price)->toBe(25050)
        ->and($plan->student_limit)->toBe(100)
        ->and($plan->group_limit)->toBeNull()
        ->and($plan->is_default)->toBeTrue(); // the first plan is the default
});

test('a plan is edited without changing its default flag by accident', function () {
    $plan = Plan::factory()->default()->create();

    $this->put(route('admin.plans.update', $plan), planTestInput(['name' => 'Renamed', 'is_default' => true, 'price' => '99']))
        ->assertRedirect(route('admin.plans.index'));

    expect($plan->refresh()->name)->toBe('Renamed')->and($plan->price)->toBe(9900);
});

test('making a plan the default takes it from the previous one', function () {
    $old = Plan::factory()->default()->create();

    $this->post(route('admin.plans.store'), planTestInput(['is_default' => true]));

    expect($old->refresh()->is_default)->toBeFalse()
        ->and(Plan::query()->where('is_default', true)->count())->toBe(1)
        ->and(Plan::query()->where('name', 'Pro')->sole()->is_default)->toBeTrue();
});

test('the only default plan cannot be unticked and the default must be active', function () {
    $plan = Plan::factory()->default()->create();

    $this->put(route('admin.plans.update', $plan), planTestInput(['is_default' => false]))->assertSessionHasErrors('is_default');
    $this->put(route('admin.plans.update', $plan), planTestInput(['is_default' => true, 'is_active' => false]))->assertSessionHasErrors('is_active');

    expect($plan->refresh()->is_default)->toBeTrue()->and($plan->is_active)->toBeTrue();
});

test('empty limits mean unlimited', function () {
    $this->post(route('admin.plans.store'), planTestInput(['student_limit' => null, 'group_limit' => null]));

    expect(Plan::query()->sole()->student_limit)->toBeNull();
});

test('the plan data is validated', function (array $overrides, string $field) {
    $this->post(route('admin.plans.store'), planTestInput($overrides))->assertSessionHasErrors($field);

    expect(Plan::query()->count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'negative price' => [['price' => '-1'], 'price'],
    'three decimals' => [['price' => '10.123'], 'price'],
    'negative trial' => [['trial_days' => -1], 'trial_days'],
    'zero student limit' => [['student_limit' => 0], 'student_limit'],
    'long description' => [['description' => str_repeat('a', 501)], 'description'],
]);

test('the name is unique but a plan keeps its own name', function () {
    $plan = Plan::factory()->create(['name' => 'Same']);

    $this->post(route('admin.plans.store'), planTestInput(['name' => 'Same']))->assertSessionHasErrors('name');
    $this->put(route('admin.plans.update', $plan), planTestInput(['name' => 'Same', 'is_default' => true]))->assertSessionHasNoErrors();
});

test('a plan can be deleted unless it is the default', function () {
    $default = Plan::factory()->default()->create();
    $other = Plan::factory()->create();

    $this->delete(route('admin.plans.destroy', $default))->assertRedirect();
    expect(Plan::query()->whereKey($default->id)->exists())->toBeTrue();

    $this->delete(route('admin.plans.destroy', $other))->assertRedirect(route('admin.plans.index'));
    expect(Plan::query()->whereKey($other->id)->exists())->toBeFalse();
});

test('only the super admin manages plans', function () {
    $plan = Plan::factory()->create();
    $owner = User::factory()->create();

    foreach ([$owner, User::factory()->assistant()->create(['organization_id' => $owner->organization_id])] as $user) {
        $this->actingAs($user);
        $this->get(route('admin.plans.index'))->assertForbidden();
        $this->post(route('admin.plans.store'), planTestInput())->assertForbidden();
        $this->put(route('admin.plans.update', $plan), planTestInput())->assertForbidden();
        $this->delete(route('admin.plans.destroy', $plan))->assertForbidden();
    }

    app('auth')->forgetGuards();
    $this->get(route('admin.plans.index'))->assertRedirect(route('login'));
});

test('the seeder adds one default starter plan and only when there is none', function () {
    $this->seed(PlanSeeder::class);
    $this->seed(PlanSeeder::class);

    $plan = Plan::query()->sole();

    expect($plan->is_default)->toBeTrue()->and($plan->price)->toBe(20000)->and($plan->student_limit)->toBe(50);
});
