<?php

use App\Enums\DiscountStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlanDiscount;
use App\Models\Subscription;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-02-10 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->plan = Plan::factory()->default()->create(['name' => 'Starter', 'price' => 20000]);
    $this->center = Organization::factory()->create();
});

function discountInput(array $overrides = []): array
{
    return [
        'plan_id' => test()->plan->id,
        'price' => '150',
        'starts_at' => '2026-02-01',
        'ends_at' => '2026-02-28',
        'months' => 3,
        'is_active' => true,
        ...$overrides,
    ];
}

function subscribeCenter(Organization $center, string $startsOn): Subscription
{
    test()->post(route('admin.organizations.subscriptions.store', $center), ['plan_id' => test()->plan->id, 'starts_on' => $startsOn])
        ->assertSessionHasNoErrors();

    return $center->subscriptions()->orderByDesc('id')->firstOrFail();
}

function renewPeriod(Subscription $period): Subscription
{
    test()->travelTo($period->ends_at);
    test()->post(route('admin.subscriptions.renew', $period));

    return Subscription::query()->where('organization_id', $period->organization_id)->orderByDesc('id')->firstOrFail();
}

test('a discount is created with its price in piasters', function () {
    $this->post(route('admin.discounts.store'), discountInput(['price' => '149.50']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.discounts.index'));

    $discount = PlanDiscount::query()->sole();

    expect($discount->price)->toBe(14950)
        ->and($discount->plan_id)->toBe($this->plan->id)
        ->and($discount->starts_at->toDateString())->toBe('2026-02-01')
        ->and($discount->ends_at->toDateString())->toBe('2026-02-28')
        ->and($discount->months)->toBe(3)
        ->and($discount->status())->toBe(DiscountStatus::RUNNING);
});

test('the discount data is validated', function (array $overrides, string $field) {
    $this->post(route('admin.discounts.store'), discountInput($overrides))->assertSessionHasErrors($field);

    expect(PlanDiscount::query()->count())->toBe(0);
})->with([
    'no plan' => [['plan_id' => ''], 'plan_id'],
    'unknown plan' => [['plan_id' => 9999], 'plan_id'],
    'same as the plan price' => [['price' => '200'], 'price'],
    'above the plan price' => [['price' => '250'], 'price'],
    'negative price' => [['price' => '-1'], 'price'],
    'no start' => [['starts_at' => ''], 'starts_at'],
    'bad start' => [['starts_at' => '01/02/2026'], 'starts_at'],
    'no end' => [['ends_at' => ''], 'ends_at'],
    'end before start' => [['ends_at' => '2026-01-31'], 'ends_at'],
    'no months' => [['months' => 0], 'months'],
]);

test('a plan has one active discount at a time', function () {
    PlanDiscount::factory()->for($this->plan)->between('2026-02-10', '2026-02-20')->create();
    $otherPlan = Plan::factory()->create(['price' => 20000]);

    $this->post(route('admin.discounts.store'), discountInput(['starts_at' => '2026-02-20', 'ends_at' => '2026-03-01']))->assertSessionHasErrors('starts_at');
    $this->post(route('admin.discounts.store'), discountInput(['starts_at' => '2026-02-21', 'ends_at' => '2026-03-01']))->assertSessionHasNoErrors();
    $this->post(route('admin.discounts.store'), discountInput(['plan_id' => $otherPlan->id]))->assertSessionHasNoErrors();
    $this->post(route('admin.discounts.store'), discountInput(['is_active' => false]))->assertSessionHasNoErrors();

    expect(PlanDiscount::query()->count())->toBe(4);
});

test('editing a discount keeps its plan and does not clash with itself', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->between('2026-02-01', '2026-02-20')->create();
    $otherPlan = Plan::factory()->create();

    $this->put(route('admin.discounts.update', $discount), discountInput(['plan_id' => $otherPlan->id, 'price' => '120', 'months' => 2]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.discounts.index'));

    $discount->refresh();

    expect($discount->plan_id)->toBe($this->plan->id)
        ->and($discount->price)->toBe(12000)
        ->and($discount->months)->toBe(2)
        ->and($discount->ends_at->toDateString())->toBe('2026-02-28');
});

test('a discount is stopped and turned on again', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->create();

    $this->patch(route('admin.discounts.status', $discount))->assertRedirect(route('admin.discounts.index'));
    expect($discount->refresh()->is_active)->toBeFalse();

    $this->patch(route('admin.discounts.status', $discount));
    expect($discount->refresh()->is_active)->toBeTrue();
});

test('a stopped discount stays off when it clashes with another one or is not below the plan price', function () {
    $stopped = PlanDiscount::factory()->for($this->plan)->stopped()->create();
    $running = PlanDiscount::factory()->for($this->plan)->create();

    $this->patch(route('admin.discounts.status', $stopped));
    expect($stopped->refresh()->is_active)->toBeFalse();

    $running->update(['is_active' => false]);
    $this->plan->update(['price' => 15000]);

    $this->patch(route('admin.discounts.status', $stopped));
    expect($stopped->refresh()->is_active)->toBeFalse();
});

test('the list shows where each discount stands', function () {
    PlanDiscount::factory()->for($this->plan)->between('2026-04-01', '2026-04-10')->create();
    PlanDiscount::factory()->for($this->plan)->between('2026-03-01', '2026-03-10')->stopped()->create();
    PlanDiscount::factory()->for($this->plan)->between('2026-02-01', '2026-02-10')->create();
    PlanDiscount::factory()->for($this->plan)->between('2026-01-01', '2026-01-10')->create();

    $this->get(route('admin.discounts.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/discounts/Index')
        ->has('discounts', 4)
        ->where('discounts.0.status', 'upcoming')
        ->where('discounts.1.status', 'stopped')
        ->where('discounts.2.status', 'running') // its last day is today
        ->where('discounts.3.status', 'ended')
        ->where('discounts.2.plan_name', 'Starter')
        ->where('discounts.2.plan_price', 200)
        ->where('discounts.2.price', 150));
});

test('the discount pages open', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->create();

    $this->get(route('admin.discounts.create'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/discounts/Create')
        ->where('plans.0.price', 200));
    $this->get(route('admin.discounts.edit', $discount))->assertInertia(fn (Assert $page) => $page
        ->component('admin/discounts/Edit')
        ->where('discount.id', $discount->id));
});

test('three months of discount: three periods at the discount price and the fourth at the plan price', function () {
    // The 31st is the hard case: the months end on the 28th, the 31st and the 30th.
    $this->travelTo('2026-01-31');
    $discount = PlanDiscount::factory()->for($this->plan)->create(['months' => 3]);

    $periods = [subscribeCenter($this->center, '2026-01-31')];

    foreach (range(1, 4) as $renewal) {
        $periods[] = renewPeriod($periods[$renewal - 1]);
    }

    expect(array_map(fn (Subscription $period): int => $period->price, $periods))->toBe([15000, 15000, 15000, 20000, 20000])
        ->and($periods[0]->discount_id)->toBe($discount->id)
        ->and($periods[0]->discount_ends_at?->toDateString())->toBe('2026-04-30')
        ->and($periods[2]->discount_id)->toBe($discount->id)
        ->and($periods[3]->starts_at->toDateString())->toBe('2026-04-30')
        ->and($periods[3]->discount_id)->toBeNull()
        ->and($periods[3]->discount_ends_at)->toBeNull();
});

test('a center that subscribes outside the discount days pays the plan price', function (string $today) {
    PlanDiscount::factory()->for($this->plan)->between('2026-02-05', '2026-02-15')->create();
    $this->travelTo($today);

    $period = subscribeCenter($this->center, $today);

    expect($period->price)->toBe(20000)
        ->and($period->discount_id)->toBeNull()
        ->and($period->discount_ends_at)->toBeNull();
})->with(['the day before' => '2026-02-04', 'the day after' => '2026-02-16']);

test('the first and the last day of the discount count', function (string $today) {
    PlanDiscount::factory()->for($this->plan)->between('2026-02-05', '2026-02-15')->create();
    $this->travelTo($today);

    expect(subscribeCenter($this->center, $today)->price)->toBe(15000);
})->with(['first day' => '2026-02-05', 'last day' => '2026-02-15']);

test('a stopped discount gives nothing to a new subscriber', function () {
    PlanDiscount::factory()->for($this->plan)->stopped()->create();

    expect(subscribeCenter($this->center, '2026-02-10')->price)->toBe(20000);
});

test('existing subscribers are not changed by a new discount', function () {
    $running = Subscription::factory()->for($this->plan)->between('2026-01-10', '2026-02-10')->create(['organization_id' => $this->center->id, 'billing_day' => 10]);
    $left = Organization::factory()->create();
    Subscription::factory()->for($this->plan)->between('2025-10-01', '2025-11-01')->create(['organization_id' => $left->id]);
    PlanDiscount::factory()->for($this->plan)->create();

    // One renews and the other comes back after a gap: both subscribed before.
    expect(renewPeriod($running)->price)->toBe(20000)
        ->and(subscribeCenter($left, '2026-02-10')->price)->toBe(20000);
});

test('a month that was cancelled as a mistake does not lose the discount', function () {
    PlanDiscount::factory()->for($this->plan)->create();
    Subscription::factory()->for($this->plan)->cancelled()->create(['organization_id' => $this->center->id]);

    expect(subscribeCenter($this->center, '2026-02-10')->price)->toBe(15000);
});

test('stopping or changing a discount does not touch who already has it', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->create();
    $first = subscribeCenter($this->center, '2026-02-10');

    $discount->update(['price' => 5000, 'months' => 1, 'is_active' => false]);

    expect(renewPeriod($first)->price)->toBe(15000);
});

test('a renewal never costs more than the plan', function () {
    PlanDiscount::factory()->for($this->plan)->create();
    $first = subscribeCenter($this->center, '2026-02-10');
    $this->plan->update(['price' => 10000]);

    expect(renewPeriod($first)->price)->toBe(10000);
});

test('the plan price stays above its active discount', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->create();
    $input = ['name' => 'Starter', 'trial_days' => 14, 'is_active' => true, 'is_default' => true, 'sort_order' => 0];

    $this->put(route('admin.plans.update', $this->plan), [...$input, 'price' => '150'])->assertSessionHasErrors('price');
    $this->put(route('admin.plans.update', $this->plan), [...$input, 'price' => '151'])->assertSessionHasNoErrors();

    $discount->update(['is_active' => false]);
    $this->put(route('admin.plans.update', $this->plan), [...$input, 'price' => '100'])->assertSessionHasNoErrors();
});

test('the sign-up form shows the discount that runs today next to its plan', function () {
    $other = Plan::factory()->create(['sort_order' => 5]);
    PlanDiscount::factory()->for($this->plan)->between('2026-02-01', '2026-02-20')->create();
    PlanDiscount::factory()->for($other)->between('2026-03-01', '2026-03-20')->create();

    app('auth')->forgetGuards();

    $this->get(route('register'))->assertInertia(fn (Assert $page) => $page
        ->where('plans.0.price', 200)
        ->where('plans.0.discount.price', 150)
        ->where('plans.0.discount.ends_at', '2026-02-20')
        ->where('plans.0.discount.months', 3)
        ->where('plans.1.discount', null));
});

test('the center page shows the discount of each plan and the periods that have it', function () {
    PlanDiscount::factory()->for($this->plan)->create();
    subscribeCenter($this->center, '2026-02-10');

    $this->get(route('admin.organizations.show', $this->center))->assertInertia(fn (Assert $page) => $page
        ->where('plans.0.discount.price', 150)
        ->where('subscriptions.0.price', 150)
        ->where('subscriptions.0.discount_ends_at', '2026-05-10'));
});

test('a plan without subscriptions is deleted with its discounts', function () {
    $plan = Plan::factory()->create();
    PlanDiscount::factory()->for($plan)->create();

    $this->delete(route('admin.plans.destroy', $plan));

    expect(Plan::query()->whereKey($plan->id)->exists())->toBeFalse()
        ->and(PlanDiscount::query()->count())->toBe(0);
});

test('only the super admin manages discounts', function () {
    $discount = PlanDiscount::factory()->for($this->plan)->create();
    $owner = User::factory()->create();

    foreach ([$owner, User::factory()->assistant()->create(['organization_id' => $owner->organization_id])] as $user) {
        $this->actingAs($user);
        $this->get(route('admin.discounts.index'))->assertForbidden();
        $this->post(route('admin.discounts.store'), discountInput())->assertForbidden();
        $this->put(route('admin.discounts.update', $discount), discountInput())->assertForbidden();
        $this->patch(route('admin.discounts.status', $discount))->assertForbidden();
    }

    app('auth')->forgetGuards();
    $this->get(route('admin.discounts.index'))->assertRedirect(route('login'));
});
