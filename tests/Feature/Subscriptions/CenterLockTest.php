<?php

use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // A center with no period at all: each test adds the periods it needs.
    $this->center = Organization::factory()->create();
    $this->owner = User::factory()->create(['organization_id' => $this->center->id]);
    $this->plan = Plan::factory()->create(['name' => 'Basic', 'trial_days' => 14]);
    $this->actingAs($this->owner);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function lockTrial(Organization $center, Plan $plan, string $startsAt, string $endsAt, array $attributes = []): Subscription
{
    return Subscription::factory()->trial()->between($startsAt, $endsAt)->create([
        'organization_id' => $center->id,
        'plan_id' => $plan->id,
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function lockPaidMonth(Organization $center, Plan $plan, string $startsAt, string $endsAt, array $attributes = []): Subscription
{
    return Subscription::factory()->between($startsAt, $endsAt)->create([
        'organization_id' => $center->id,
        'plan_id' => $plan->id,
        ...$attributes,
    ]);
}

function lockDay(int $offset): string
{
    return today()->addDays($offset)->toDateString();
}

function lockedScreen(): Closure
{
    return fn (Assert $page) => $page->component('subscription/Locked');
}

test('a center on a running trial opens its screens and sees the trial', function () {
    lockTrial($this->center, $this->plan, lockDay(-4), lockDay(10));

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('subscription.locked', false)
        ->where('subscription.trial.plan_name', 'Basic')
        ->where('subscription.trial.days', 14)
        ->where('subscription.trial.days_left', 10)
        ->where('subscription.trial.starts_at', lockDay(-4))
        ->where('subscription.trial.ends_at', lockDay(10)));
});

test('the trial banner carries the day the data is deleted, three months after the trial ends', function () {
    lockTrial($this->center, $this->plan, lockDay(-4), lockDay(10));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('subscription.deletion_date', today()->addDays(10)->addMonthsNoOverflow(3)->toDateString())
        ->where('subscription.retention_months', 3));
});

test('the last day of the trial still opens the center and counts one day left', function () {
    lockTrial($this->center, $this->plan, lockDay(-13), lockDay(1));

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('subscription.trial.days_left', 1));
});

test('a center with a paid month opens its screens and sees no trial or deletion date', function () {
    lockPaidMonth($this->center, $this->plan, lockDay(-3), lockDay(27));

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('subscription.locked', false)
        ->where('subscription.trial', null)
        ->where('subscription.deletion_date', null));
});

test('a center that was never subscribed is locked too', function () {
    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.reason', 'no_subscription')
        ->where('access.plan_name', null)
        ->where('access.deletion_date', null));
});

test('a new center made by the factory starts on a trial and is open', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
    expect($user->organization->subscriptions()->count())->toBe(1);
});

test('a center whose trial ended is sent to the lock screen with the deletion date', function () {
    lockTrial($this->center, $this->plan, lockDay(-14), lockDay(0));

    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    $this->get(route('subscription.locked'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('subscription/Locked')
        ->where('access.locked', true)
        ->where('access.reason', 'trial_ended')
        ->where('access.plan_name', 'Basic')
        ->where('access.deletion_date', today()->addMonthsNoOverflow(3)->toDateString())
        ->where('access.retention_months', 3)
        ->where('access.suspension', null));
});

test('the lock screen shows the platform whatsapp number and a link to it', function () {
    lockTrial($this->center, $this->plan, lockDay(-14), lockDay(0));

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.whatsapp.number', '01009160863')
        ->where('access.whatsapp.url', fn (string $url) => str_starts_with($url, 'https://wa.me/201009160863?text=')));
});

test('the whatsapp number comes from the configuration', function () {
    config(['kashkool.whatsapp' => '01112223334']);
    lockTrial($this->center, $this->plan, lockDay(-14), lockDay(0));

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.whatsapp.number', '01112223334')
        ->where('access.whatsapp.url', fn (string $url) => str_starts_with($url, 'https://wa.me/201112223334?text=')));
});

test('a center whose paid month ended is locked and its data is not marked for deletion', function () {
    lockTrial($this->center, $this->plan, lockDay(-60), lockDay(-46));
    lockPaidMonth($this->center, $this->plan, lockDay(-31), lockDay(0));

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.reason', 'subscription_ended')
        ->where('access.deletion_date', null));
});

test('a center whose paid month ended today is locked until it renews', function () {
    lockPaidMonth($this->center, $this->plan, lockDay(-31), lockDay(0));

    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    lockPaidMonth($this->center, $this->plan, lockDay(0), lockDay(30));

    $this->get(route('dashboard'))->assertOk();
});

test('a center whose periods were all cancelled is locked', function () {
    lockTrial($this->center, $this->plan, lockDay(-2), lockDay(12), ['status' => 'cancelled', 'cancelled_at' => now()]);

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.reason', 'no_subscription')
        ->where('access.deletion_date', today()->addMonthsNoOverflow(3)->toDateString()));
});

test('a trial cancelled early is counted from the day it was cancelled', function () {
    lockTrial($this->center, $this->plan, lockDay(-10), lockDay(4), [
        'status' => 'cancelled',
        'cancelled_at' => now()->subDays(2),
    ]);

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.deletion_date', today()->subDays(2)->addMonthsNoOverflow(3)->toDateString()));
});

test('a suspended center is locked even while its trial runs, and sees the reason and contact', function () {
    lockTrial($this->center, $this->plan, lockDay(-2), lockDay(12));
    $this->center->forceFill([
        'suspended_at' => now(),
        'suspension_reason' => 'Unpaid invoice',
        'suspension_contact' => '01000000000',
    ])->save();

    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.reason', 'suspended')
        ->where('access.suspension.reason', 'Unpaid invoice')
        ->where('access.suspension.contact', '01000000000')
        ->where('access.trial', null)
        ->where('access.deletion_date', null));
});

test('a suspended center without a reason is still locked', function () {
    lockPaidMonth($this->center, $this->plan, lockDay(-3), lockDay(27));
    $this->center->forceFill(['suspended_at' => now()])->save();

    $this->get(route('subscription.locked'))->assertInertia(fn (Assert $page) => $page
        ->where('access.reason', 'suspended')
        ->where('access.suspension.reason', null)
        ->where('access.suspension.contact', null));
});

test('every center screen is locked, reads and writes alike', function (string $route) {
    $this->center->forceFill(['suspended_at' => now()])->save();

    $this->get(route($route))->assertRedirect(route('subscription.locked'));
})->with([
    'dashboard',
    'groups.index',
    'groups.create',
    'students.index',
    'guardians.index',
    'sessions.index',
    'messages.index',
    'charges.index',
    'overdue.index',
    'exams.index',
    'reports.index',
    'team.index',
    'notifications.edit',
]);

test('a locked center cannot save anything either', function () {
    $this->center->forceFill(['suspended_at' => now()])->save();

    $this->post(route('groups.store'), ['name' => 'Math'])->assertRedirect(route('subscription.locked'));

    expect($this->center->groups()->count())->toBe(0);
});

test('the account settings and logout stay open for a locked center', function () {
    $this->center->forceFill(['suspended_at' => now()])->save();

    $this->get(route('profile.edit'))->assertOk();
    $this->post(route('logout'));

    $this->assertGuest();
});

test('lifting the suspension or renewing opens the center again at once', function () {
    lockTrial($this->center, $this->plan, lockDay(-2), lockDay(12));
    $this->center->forceFill(['suspended_at' => now()])->save();
    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    // The acting user keeps its loaded center between requests inside one test; a real request loads it fresh.
    $this->center->forceFill(['suspended_at' => null])->save();
    $this->owner->unsetRelation('organization');
    $this->get(route('dashboard'))->assertOk();

    Subscription::query()->delete();
    lockTrial($this->center, $this->plan, lockDay(-20), lockDay(-6));
    $this->get(route('dashboard'))->assertRedirect(route('subscription.locked'));

    lockPaidMonth($this->center, $this->plan, lockDay(0), lockDay(30));
    $this->get(route('dashboard'))->assertOk();
});

test('a center that is not locked cannot stay on the lock screen', function () {
    lockTrial($this->center, $this->plan, lockDay(-2), lockDay(12));

    $this->get(route('subscription.locked'))->assertRedirect(route('dashboard'));
});

test('the lock screen belongs to centers only', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('subscription.locked'))->assertRedirect(route('admin.index'));
});

test('guests are sent to the login page', function () {
    app('auth')->forgetGuards();

    $this->get(route('subscription.locked'))->assertRedirect(route('login'));
});

test('the super admin is never locked and gets no subscription props', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('subscription', null));
});

test('another center being locked does not lock this one', function () {
    $other = Organization::factory()->create(['suspended_at' => now()]);
    lockTrial($other, $this->plan, lockDay(-30), lockDay(-16));
    lockTrial($this->center, $this->plan, lockDay(-2), lockDay(12));

    $this->get(route('dashboard'))->assertOk();
});
