<?php

use App\Actions\Subscriptions\NextPeriodEnd;
use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
    $this->actingAs($this->admin);
    $this->center = Organization::factory()->create(['name' => 'Alpha Center']);
});

function subDays(int $days): string
{
    return today()->addDays($days)->toDateString();
}

dataset('monthly periods', [
    'the 17th renews on the 17th' => ['2026-01-17', 17, '2026-02-17'],
    'the 31st renews on the last day of a shorter month' => ['2026-01-31', 31, '2026-02-28'],
    'the 29th in a non leap year' => ['2027-01-29', 29, '2027-02-28'],
    'the 29th in a leap year' => ['2028-01-29', 29, '2028-02-29'],
    'the 30th ending in a 31 day month' => ['2026-04-30', 30, '2026-05-30'],
    'back to the billing day after a short month' => ['2026-02-28', 31, '2026-03-31'],
    'december into january' => ['2026-12-15', 15, '2027-01-15'],
]);

test('a period ends on the billing day of the next month', function (string $start, int $billingDay, string $expected) {
    $end = app(NextPeriodEnd::class)->handle(CarbonImmutable::parse($start), $billingDay);

    expect($end->toDateString())->toBe($expected);
})->with('monthly periods');

test('assigning a plan starts a paid month with the plan price and the billing day', function () {
    $plan = Plan::factory()->create(['price' => 35000]);

    $this->post(route('admin.organizations.subscriptions.store', $this->center), ['plan_id' => $plan->id, 'starts_on' => '2026-12-17'])
        ->assertRedirect(route('admin.organizations.show', $this->center));

    $subscription = $this->center->subscriptions()->sole();

    expect($subscription->status)->toBe(SubscriptionStatus::ACTIVE)
        ->and($subscription->price)->toBe(35000)
        ->and($subscription->billing_day)->toBe(17)
        ->and($subscription->starts_at->toDateString())->toBe('2026-12-17')
        ->and($subscription->ends_at->toDateString())->toBe('2027-01-17');
});

test('the price is a copy: changing the plan later does not change the period', function () {
    $plan = Plan::factory()->create(['price' => 20000]);
    $this->post(route('admin.organizations.subscriptions.store', $this->center), ['plan_id' => $plan->id, 'starts_on' => subDays(0)]);

    $plan->update(['price' => 50000]);

    expect($this->center->subscriptions()->sole()->price)->toBe(20000);
});

test('assigning ends a running trial when the paid month starts', function () {
    Subscription::factory()->trial(14)->create(['organization_id' => $this->center->id]);
    $plan = Plan::factory()->create();

    $this->post(route('admin.organizations.subscriptions.store', $this->center), ['plan_id' => $plan->id, 'starts_on' => subDays(3)]);

    $trial = $this->center->subscriptions()->where('status', SubscriptionStatus::TRIAL)->sole();

    expect($trial->ends_at->toDateString())->toBe(subDays(3));
});

test('a center with a paid month that has not ended cannot get another one', function () {
    $plan = Plan::factory()->create();
    Subscription::factory()->create(['organization_id' => $this->center->id, 'plan_id' => $plan->id]);

    $this->post(route('admin.organizations.subscriptions.store', $this->center), ['plan_id' => $plan->id, 'starts_on' => subDays(0)])
        ->assertRedirect();

    expect($this->center->subscriptions()->count())->toBe(1);
});

test('assigning needs an active plan and a valid date', function (array $input) {
    $inactive = Plan::factory()->inactive()->create();

    $this->post(route('admin.organizations.subscriptions.store', $this->center), $input + ['plan_id' => $inactive->id, 'starts_on' => subDays(0)])
        ->assertSessionHasErrors();

    expect($this->center->subscriptions()->count())->toBe(0);
})->with([
    'inactive plan' => [[]],
    'unknown plan' => [['plan_id' => 9999]],
    'no date' => [['starts_on' => '']],
    'bad date' => [['starts_on' => '17/12/2026']],
]);

test('renewing adds the next month that starts when the previous one ends', function () {
    $this->travelTo('2026-02-10');
    $plan = Plan::factory()->create(['price' => 20000]);
    $first = Subscription::factory()->create([
        'organization_id' => $this->center->id,
        'plan_id' => $plan->id,
        'billing_day' => 31,
        'starts_at' => '2026-01-31',
        'ends_at' => '2026-02-28',
    ]);
    $plan->update(['price' => 25000]);

    $this->post(route('admin.subscriptions.renew', $first))->assertRedirect(route('admin.organizations.show', $this->center));

    $second = $this->center->subscriptions()->orderByDesc('id')->first();

    expect($second->starts_at->toDateString())->toBe('2026-02-28')
        ->and($second->ends_at->toDateString())->toBe('2026-03-31')
        ->and($second->billing_day)->toBe(31)
        ->and($second->price)->toBe(25000)
        ->and($second->status)->toBe(SubscriptionStatus::ACTIVE);
});

test('a late renewal starts today and the days in between are not covered', function () {
    $this->travelTo('2026-06-10');
    $first = Subscription::factory()->create([
        'organization_id' => $this->center->id,
        'billing_day' => 31,
        'starts_at' => '2026-01-31',
        'ends_at' => '2026-02-28',
    ]);

    $this->post(route('admin.subscriptions.renew', $first))->assertRedirect();

    $second = $this->center->subscriptions()->orderByDesc('id')->first();

    expect($second->starts_at->toDateString())->toBe('2026-06-10')
        ->and($second->ends_at->toDateString())->toBe('2026-07-10')
        ->and($second->billing_day)->toBe(10)
        ->and($this->center->subscriptions()->covering('2026-04-15')->exists())->toBeFalse()
        ->and($this->center->subscriptions()->covering('2026-06-10')->exists())->toBeTrue();
});

test('renewing on the day the month ends keeps the billing day', function () {
    $this->travelTo('2026-02-28');
    $first = Subscription::factory()->create([
        'organization_id' => $this->center->id,
        'billing_day' => 31,
        'starts_at' => '2026-01-31',
        'ends_at' => '2026-02-28',
    ]);

    $this->post(route('admin.subscriptions.renew', $first));

    $second = $this->center->subscriptions()->orderByDesc('id')->first();

    expect($second->starts_at->toDateString())->toBe('2026-02-28')
        ->and($second->ends_at->toDateString())->toBe('2026-03-31')
        ->and($second->billing_day)->toBe(31);
});

test('only the latest paid month can be renewed', function () {
    $first = Subscription::factory()->create(['organization_id' => $this->center->id, 'starts_at' => '2026-01-10', 'ends_at' => '2026-02-10']);
    $this->post(route('admin.subscriptions.renew', $first));
    $this->post(route('admin.subscriptions.renew', $first));

    expect($this->center->subscriptions()->count())->toBe(2);
});

test('a trial or a cancelled month cannot be renewed', function () {
    $trial = Subscription::factory()->trial()->create(['organization_id' => $this->center->id]);
    $cancelled = Subscription::factory()->cancelled()->create(['organization_id' => $this->center->id]);

    $this->post(route('admin.subscriptions.renew', $trial));
    $this->post(route('admin.subscriptions.renew', $cancelled));

    expect($this->center->subscriptions()->count())->toBe(2);
});

test('a period is cancelled and stays as history', function () {
    $subscription = Subscription::factory()->create(['organization_id' => $this->center->id]);

    $this->patch(route('admin.subscriptions.cancel', $subscription))->assertRedirect();

    expect($subscription->fresh()->status)->toBe(SubscriptionStatus::CANCELLED)
        ->and($subscription->fresh()->cancelled_at)->not->toBeNull()
        ->and(Organization::query()->with('subscription')->find($this->center->id)->subscription)->toBeNull();
});

test('an ended period is shown as expired and a cancelled one stays cancelled', function () {
    $ended = Subscription::factory()->create(['organization_id' => $this->center->id, 'starts_at' => subDays(-40), 'ends_at' => subDays(-10)]);
    $running = Subscription::factory()->create(['organization_id' => $this->center->id]);
    $cancelled = Subscription::factory()->cancelled()->create(['organization_id' => $this->center->id, 'starts_at' => subDays(-40), 'ends_at' => subDays(-10)]);

    expect($ended->displayStatus())->toBe(SubscriptionStatus::EXPIRED)
        ->and($running->displayStatus())->toBe(SubscriptionStatus::ACTIVE)
        ->and($cancelled->displayStatus())->toBe(SubscriptionStatus::CANCELLED);
});

test('the trial length sets the end date from the start date', function () {
    $trial = Subscription::factory()->trial(14)->create(['organization_id' => $this->center->id, 'starts_at' => subDays(-5), 'ends_at' => subDays(9)]);

    $this->put(route('admin.organizations.trial.update', $this->center), ['days' => 30])->assertRedirect();
    expect($trial->fresh()->ends_at->toDateString())->toBe(subDays(25));

    $this->put(route('admin.organizations.trial.update', $this->center), ['days' => 7])->assertRedirect();
    expect($trial->fresh()->ends_at->toDateString())->toBe(subDays(2));
});

test('a shorter trial that is already in the past ends it at once', function () {
    $trial = Subscription::factory()->trial(14)->create(['organization_id' => $this->center->id, 'starts_at' => subDays(-10), 'ends_at' => subDays(4)]);

    $this->put(route('admin.organizations.trial.update', $this->center), ['days' => 3]);

    expect($trial->fresh()->ends_at->toDateString())->toBe(subDays(-7))
        ->and($trial->fresh()->displayStatus())->toBe(SubscriptionStatus::EXPIRED);
});

test('a center whose trial already ended is not reopened by a longer trial', function () {
    $ended = Subscription::factory()->trial(14)->create(['organization_id' => $this->center->id, 'starts_at' => subDays(-20), 'ends_at' => subDays(-6)]);

    $this->put(route('admin.organizations.trial.update', $this->center), ['days' => 60])->assertRedirect();

    expect($ended->fresh()->ends_at->toDateString())->toBe(subDays(-6));
});

test('the trial length is validated', function (mixed $days) {
    Subscription::factory()->trial()->create(['organization_id' => $this->center->id]);

    $this->put(route('admin.organizations.trial.update', $this->center), ['days' => $days])->assertSessionHasErrors('days');
})->with(['empty' => [''], 'negative' => [-1], 'too long' => [366], 'text' => ['abc']]);

test('the list shows every period with the center and filters by status and center name', function () {
    $other = Organization::factory()->create(['name' => 'Beta Center']);
    Subscription::factory()->trial()->create(['organization_id' => $this->center->id]);
    Subscription::factory()->create(['organization_id' => $other->id]);
    Subscription::factory()->create(['organization_id' => $other->id, 'starts_at' => subDays(-60), 'ends_at' => subDays(-30)]);
    Subscription::factory()->cancelled()->create(['organization_id' => $other->id]);

    $count = fn (array $query) => $this->get(route('admin.subscriptions.index', $query))
        ->assertInertia(fn (Assert $page) => $page->component('admin/subscriptions/Index'))
        ->viewData('page')['props']['subscriptions']['meta']['total'];

    expect($count([]))->toBe(4)
        ->and($count(['status' => 'trial']))->toBe(1)
        ->and($count(['status' => 'active']))->toBe(1)
        ->and($count(['status' => 'expired']))->toBe(1)
        ->and($count(['status' => 'cancelled']))->toBe(1)
        ->and($count(['q' => 'Alpha']))->toBe(1)
        ->and($count(['q' => 'Beta', 'status' => 'active']))->toBe(1);
});

test('the centers list shows the subscription and filters by it', function () {
    $trial = $this->center;
    $active = Organization::factory()->create(['name' => 'Active Center']);
    $expired = Organization::factory()->create(['name' => 'Expired Center']);
    $none = Organization::factory()->create(['name' => 'None Center']);
    Subscription::factory()->trial()->create(['organization_id' => $trial->id]);
    Subscription::factory()->create(['organization_id' => $active->id]);
    Subscription::factory()->create(['organization_id' => $expired->id, 'starts_at' => subDays(-60), 'ends_at' => subDays(-30)]);

    $names = fn (string $state) => collect($this->get(route('admin.organizations.index', ['subscription' => $state]))
        ->viewData('page')['props']['organizations']['data'])->pluck('name')->all();

    expect($names('trial'))->toBe(['Alpha Center'])
        ->and($names('active'))->toBe(['Active Center'])
        ->and($names('expired'))->toBe(['Expired Center'])
        ->and($names('none'))->toBe(['None Center'])
        ->and($names('all'))->toHaveCount(4);

    $this->get(route('admin.organizations.index'))->assertInertia(fn (Assert $page) => $page
        ->where('organizations.data.3.subscription.status', 'trial')
        ->where('organizations.data.3.subscription.status_label', SubscriptionStatus::TRIAL->label())
        ->where('organizations.data.0.subscription', null));
});

test('the center page lists its periods and the active plans', function () {
    $starter = Plan::factory()->default()->create(['name' => 'Starter']);
    Plan::factory()->inactive()->create(['name' => 'Old']);
    Subscription::factory()->create(['organization_id' => $this->center->id, 'plan_id' => $starter->id]);

    $this->get(route('admin.organizations.show', $this->center))->assertInertia(fn (Assert $page) => $page
        ->has('subscriptions', 1)
        ->has('plans', 1)
        ->where('plans.0.label', 'Starter')
        ->where('plans.0.is_default', true));
});

test('a plan that has subscriptions cannot be deleted', function () {
    $plan = Plan::factory()->create();
    Subscription::factory()->create(['organization_id' => $this->center->id, 'plan_id' => $plan->id]);

    $this->delete(route('admin.plans.destroy', $plan))->assertRedirect();

    expect(Plan::query()->whereKey($plan->id)->exists())->toBeTrue();
});

test('only the super admin records subscriptions', function () {
    $subscription = Subscription::factory()->create(['organization_id' => $this->center->id]);
    $plan = Plan::factory()->create();
    $owner = User::factory()->create(['organization_id' => $this->center->id]);

    foreach ([$owner, User::factory()->assistant()->create(['organization_id' => $this->center->id])] as $user) {
        $this->actingAs($user);
        $this->get(route('admin.subscriptions.index'))->assertForbidden();
        $this->post(route('admin.organizations.subscriptions.store', $this->center), ['plan_id' => $plan->id, 'starts_on' => subDays(0)])->assertForbidden();
        $this->post(route('admin.subscriptions.renew', $subscription))->assertForbidden();
        $this->patch(route('admin.subscriptions.cancel', $subscription))->assertForbidden();
        $this->put(route('admin.organizations.trial.update', $this->center), ['days' => 5])->assertForbidden();
    }

    app('auth')->forgetGuards();
    $this->get(route('admin.subscriptions.index'))->assertRedirect(route('login'));
});

test('a center sees only its own periods', function () {
    $other = Organization::factory()->create();
    Subscription::factory()->create(['organization_id' => $other->id]);
    $mine = Subscription::factory()->create(['organization_id' => $this->center->id]);

    $owner = User::factory()->create(['organization_id' => $this->center->id]);
    $this->actingAs($owner);

    expect(Subscription::query()->pluck('id')->all())->toBe([$mine->id]);
});

test('the dates of a period are stored as plain days', function () {
    $period = Subscription::factory()->create(['organization_id' => $this->center->id, 'starts_at' => '2026-03-05', 'ends_at' => '2026-04-05']);

    $raw = DB::table('subscriptions')->where('id', $period->id)->first();

    expect($raw->starts_at)->toBe('2026-03-05')
        ->and($raw->ends_at)->toBe('2026-04-05')
        ->and($period->fresh()->ends_at->toDateString())->toBe('2026-04-05');
});

test('the super admin suspends an account with a reason and contact details', function () {
    $this->post(route('admin.organizations.suspension.store', $this->center), [
        'reason' => 'Payment not received',
        'contact' => '01012345678',
    ])->assertRedirect(route('admin.organizations.show', $this->center));

    $center = $this->center->fresh();

    expect($center->isSuspended())->toBeTrue()
        ->and($center->suspension_reason)->toBe('Payment not received')
        ->and($center->suspension_contact)->toBe('01012345678');

    $this->get(route('admin.organizations.show', $this->center))->assertInertia(fn (Assert $page) => $page
        ->where('organization.suspension.reason', 'Payment not received')
        ->where('organization.suspension.contact', '01012345678'));
});

test('the reason and the contact details are optional', function () {
    $this->post(route('admin.organizations.suspension.store', $this->center))->assertRedirect();

    $center = $this->center->fresh();

    expect($center->isSuspended())->toBeTrue()
        ->and($center->suspension_reason)->toBeNull()
        ->and($center->suspension_contact)->toBeNull();
});

test('suspending again changes the reason and keeps the first date', function () {
    $this->travelTo('2026-03-01 10:00:00');
    $this->post(route('admin.organizations.suspension.store', $this->center), ['reason' => 'First']);

    $this->travelTo('2026-03-09 10:00:00');
    $this->post(route('admin.organizations.suspension.store', $this->center), ['reason' => 'Second', 'contact' => 'help@example.com']);

    $center = $this->center->fresh();

    expect($center->suspension_reason)->toBe('Second')
        ->and($center->suspension_contact)->toBe('help@example.com')
        ->and($center->suspended_at->toDateString())->toBe('2026-03-01');
});

test('the suspension text is validated', function (array $data) {
    $this->post(route('admin.organizations.suspension.store', $this->center), $data)->assertSessionHasErrors(array_key_first($data));

    expect($this->center->fresh()->isSuspended())->toBeFalse();
})->with([
    'reason too long' => [['reason' => str_repeat('a', 501)]],
    'contact too long' => [['contact' => str_repeat('a', 256)]],
]);

test('lifting the suspension clears the reason and the contact details', function () {
    $this->post(route('admin.organizations.suspension.store', $this->center), ['reason' => 'Late', 'contact' => '010']);

    $this->delete(route('admin.organizations.suspension.destroy', $this->center))->assertRedirect(route('admin.organizations.show', $this->center));

    $center = $this->center->fresh();

    expect($center->isSuspended())->toBeFalse()
        ->and($center->suspension_reason)->toBeNull()
        ->and($center->suspension_contact)->toBeNull();
});

test('the centers list shows and filters the suspended centers', function () {
    $suspended = Organization::factory()->create(['name' => 'Stopped Center']);
    $this->post(route('admin.organizations.suspension.store', $suspended), ['reason' => 'Late']);

    $names = fn (string $state) => collect($this->get(route('admin.organizations.index', ['subscription' => $state]))
        ->viewData('page')['props']['organizations']['data'])->pluck('name')->all();

    expect($names('suspended'))->toBe(['Stopped Center'])
        ->and($names('all'))->toHaveCount(2);
});

test('only the super admin suspends an account', function () {
    $owner = User::factory()->create(['organization_id' => $this->center->id]);

    $this->actingAs($owner);
    $this->post(route('admin.organizations.suspension.store', $this->center), ['reason' => 'x'])->assertForbidden();
    $this->delete(route('admin.organizations.suspension.destroy', $this->center))->assertForbidden();

    expect($this->center->fresh()->isSuspended())->toBeFalse();
});

test('centers that existed before subscriptions get a trial of the default plan starting today', function () {
    $plan = Plan::factory()->default()->create(['trial_days' => 10]);
    $old = Organization::factory()->create(['name' => 'Old Center']);
    $subscribed = Organization::factory()->create();
    $paid = Subscription::factory()->create(['organization_id' => $subscribed->id, 'plan_id' => $plan->id]);

    // Run the migration again, as if it had not run yet.
    $name = '2026_12_31_000400_start_trials_for_existing_centers';
    DB::table('migrations')->where('migration', $name)->delete();
    $this->artisan('migrate', ['--path' => "database/migrations/{$name}.php"])->assertSuccessful();

    $trial = $old->subscriptions()->sole();

    expect($trial->status)->toBe(SubscriptionStatus::TRIAL)
        ->and($trial->plan_id)->toBe($plan->id)
        ->and($trial->price)->toBe(0)
        ->and($trial->starts_at->toDateString())->toBe(today()->toDateString())
        ->and($trial->ends_at->toDateString())->toBe(today()->addDays(10)->toDateString())
        ->and($subscribed->subscriptions()->pluck('id')->all())->toBe([$paid->id])
        ->and($this->center->subscriptions()->count())->toBe(1);
});

test('a cancelled period that has not ended is restored as what it was', function () {
    $trial = Subscription::factory()->trial()->cancelled()->create(['organization_id' => $this->center->id]);

    $this->patch(route('admin.subscriptions.restore', $trial))->assertRedirect(route('admin.organizations.show', $this->center));

    expect($trial->fresh()->status)->toBe(SubscriptionStatus::TRIAL)
        ->and($trial->fresh()->cancelled_at)->toBeNull();

    $paid = Subscription::factory()->cancelled()->create(['organization_id' => Organization::factory()->create()->id]);
    $this->patch(route('admin.subscriptions.restore', $paid));

    expect($paid->fresh()->status)->toBe(SubscriptionStatus::ACTIVE);
});

test('a period that is not cancelled, has ended, or has a running one beside it is not restored', function () {
    $running = Subscription::factory()->create(['organization_id' => $this->center->id]);
    $ended = Subscription::factory()->cancelled()->create(['organization_id' => Organization::factory()->create()->id, 'starts_at' => subDays(-40), 'ends_at' => subDays(-10)]);

    $other = Organization::factory()->create();
    Subscription::factory()->create(['organization_id' => $other->id]);
    $blocked = Subscription::factory()->cancelled()->create(['organization_id' => $other->id]);

    $this->patch(route('admin.subscriptions.restore', $running))->assertRedirect();
    $this->patch(route('admin.subscriptions.restore', $ended))->assertRedirect();
    $this->patch(route('admin.subscriptions.restore', $blocked))->assertRedirect();

    expect($running->fresh()->status)->toBe(SubscriptionStatus::ACTIVE)
        ->and($ended->fresh()->status)->toBe(SubscriptionStatus::CANCELLED)
        ->and($blocked->fresh()->status)->toBe(SubscriptionStatus::CANCELLED);
});

test('only the super admin restores a period', function () {
    $cancelled = Subscription::factory()->cancelled()->create(['organization_id' => $this->center->id]);
    $this->actingAs(User::factory()->create(['organization_id' => $this->center->id]));

    $this->patch(route('admin.subscriptions.restore', $cancelled))->assertForbidden();
});
