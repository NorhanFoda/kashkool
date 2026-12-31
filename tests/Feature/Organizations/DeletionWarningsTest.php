<?php

use App\Enums\AdminNotificationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Queries\Subscriptions\CenterAccessQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-06-15 10:00:00');
    $this->admin = User::factory()->superAdmin()->create();
});

/**
 * A center whose only period is a trial that ended on the given day (Y-m-d); it is deleted three months later.
 */
function warnCenter(string $name, string $trialEnd): Organization
{
    $center = Organization::factory()->create(['name' => $name]);

    User::factory()->create(['organization_id' => $center->id, 'name' => 'Omar Owner', 'phone' => '+201012345678']);

    Subscription::factory()->trial()->between(CarbonImmutable::parse($trialEnd)->subDays(14)->toDateString(), $trialEnd)->create([
        'organization_id' => $center->id,
        'plan_id' => (Plan::query()->where('name', 'Basic')->first() ?? Plan::factory()->create(['name' => 'Basic']))->id,
    ]);

    return $center;
}

function warnRun(): void
{
    Artisan::call('organizations:notify-upcoming-deletions');
}

function warnings(): int
{
    return AdminNotification::query()->where('type', AdminNotificationType::DELETION_WARNING)->count();
}

test('the admin is warned three days before the deletion by default', function () {
    // Deleted on 2027-06-18: three days from today.
    $center = warnCenter('Soon', '2027-03-18');

    warnRun();

    $notification = AdminNotification::query()->where('type', AdminNotificationType::DELETION_WARNING)->firstOrFail();

    expect($notification->organization_id)->toBe($center->id)
        ->and($notification->organization_name)->toBe('Soon')
        ->and($notification->data['deletion_date'])->toBe('2027-06-18')
        ->and($notification->data['plan_name'])->toBe('Basic')
        ->and($notification->data['owner']['name'])->toBe('Omar Owner');
});

test('a center that is further away is not warned yet', function () {
    warnCenter('Later', '2027-03-19');

    warnRun();

    expect(warnings())->toBe(0);
});

test('no warning is sent on the deletion day itself', function () {
    warnCenter('Today', '2027-03-15');

    warnRun();

    expect(warnings())->toBe(0);
});

test('one warning per center even when the job runs twice', function () {
    warnCenter('Soon', '2027-03-17');

    $this->artisan('organizations:notify-upcoming-deletions')->expectsOutput('Notifications created: 1')->assertSuccessful();
    $this->artisan('organizations:notify-upcoming-deletions')->expectsOutput('Notifications created: 0')->assertSuccessful();

    expect(warnings())->toBe(1);
});

test('centers that will not be deleted are never warned', function () {
    $paid = warnCenter('Paid', '2027-03-17');
    Subscription::factory()->between('2026-01-01', '2026-02-01')->create(['organization_id' => $paid->id, 'plan_id' => Plan::factory(), 'billing_day' => 1]);

    $suspended = warnCenter('Suspended', '2027-03-17');
    $suspended->forceFill(['suspended_at' => now()])->save();

    $subscribed = warnCenter('Subscribed', '2027-03-17');
    Subscription::factory()->trial()->between('2027-06-01', '2027-07-01')->create(['organization_id' => $subscribed->id, 'plan_id' => Plan::factory()]);

    Organization::factory()->create(['name' => 'No period']);

    warnRun();

    expect(warnings())->toBe(0);
});

test('the number of warning days can be changed by the admin', function () {
    warnCenter('Ten days', '2027-03-25');

    warnRun();
    expect(warnings())->toBe(0);

    $this->actingAs($this->admin)->patch(route('admin.deletions.warning-days'), ['days' => 10])->assertRedirect();

    expect(PlatformSetting::query()->whereKey('deletion_warning_days')->value('value'))->toBe('10');

    warnRun();
    expect(warnings())->toBe(1);
});

test('the warning days are validated and only the super admin sets them', function (mixed $days) {
    $this->actingAs($this->admin)->patch(route('admin.deletions.warning-days'), ['days' => $days])->assertSessionHasErrors('days');
})->with([0, 61, 'abc', null]);

test('owners and guests cannot reach the deletions screens', function () {
    $center = warnCenter('Soon', '2027-03-17');
    $owner = User::query()->where('organization_id', $center->id)->firstOrFail();

    $this->get(route('admin.deletions.index'))->assertRedirect(route('login'));

    $this->actingAs($owner);
    $this->get(route('admin.deletions.index'))->assertForbidden();
    $this->patch(route('admin.deletions.warning-days'), ['days' => 5])->assertForbidden();
    $this->post(route('admin.deletions.exempt', $center), ['days' => 5])->assertForbidden();
    $this->delete(route('admin.deletions.unexempt', $center))->assertForbidden();
});

test('the list shows the centers close to deletion and the exempted ones, soonest first', function () {
    warnCenter('Later', '2027-03-20');
    warnCenter('Second', '2027-03-17');
    warnCenter('First', '2027-03-16');
    $exempt = warnCenter('Exempt', '2027-02-01');
    $exempt->forceFill(['deletion_exempt_until' => '2027-09-01'])->save();

    $this->actingAs($this->admin)->get(route('admin.deletions.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/deletions/Index')
        ->where('warningDays', 3)
        ->has('centers', 3)
        ->where('centers.0.name', 'First')
        ->where('centers.1.name', 'Second')
        ->where('centers.2.name', 'Exempt')
        ->where('centers.0.days_left', 1)
        ->where('centers.0.deletion_date', '2027-06-16')
        ->where('centers.2.exempt_until', '2027-09-01')
        ->where('centers.2.deletion_date', '2027-09-02'));
});

test('the list carries the whatsapp messages to the owner', function () {
    $center = warnCenter('Soon', '2027-03-17');

    $this->actingAs($this->admin)->get(route('admin.deletions.index'))->assertInertia(function (Assert $page) {
        $page->where('centers.0.exempt_until', null)->where('centers.0.whatsapp_exempt_url', null);

        $url = $page->toArray()['props']['centers'][0]['whatsapp_warning_url'];

        expect($url)->toStartWith('https://wa.me/201012345678?text=')
            ->and(urldecode($url))->toContain('Soon')->toContain('2027-06-17');
    });

    $this->post(route('admin.deletions.exempt', $center), ['days' => 20])->assertRedirect();

    $this->get(route('admin.deletions.index'))->assertInertia(function (Assert $page) {
        $url = $page->toArray()['props']['centers'][0]['whatsapp_exempt_url'];

        expect($url)->toStartWith('https://wa.me/201012345678?text=')
            ->and(urldecode($url))->toContain('20')->toContain('2027-07-05');
    });
});

test('an exempted center is not deleted until the exemption ends', function () {
    $center = warnCenter('Exempt', '2027-03-15');

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 10])->assertRedirect();

    expect($center->fresh()->deletion_exempt_until->toDateString())->toBe('2027-06-25');

    Artisan::call('organizations:purge-abandoned-trials');
    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();

    $this->travelTo('2027-06-25 10:00:00');
    Artisan::call('organizations:purge-abandoned-trials');
    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();

    $this->travelTo('2027-06-26 10:00:00');
    Artisan::call('organizations:purge-abandoned-trials');
    expect(Organization::query()->whereKey($center->id)->exists())->toBeFalse();
});

test('an exemption shorter than the normal wait changes nothing', function () {
    $center = warnCenter('Far', '2027-05-01');

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 5])->assertRedirect();

    $date = Organization::deletionDateFor($center->subscriptions()->get(), $center->fresh()->deletion_exempt_until);

    expect($date->toDateString())->toBe('2027-08-01');
});

test('the lock screen shows the day the exempted center is deleted', function () {
    $center = warnCenter('Exempt', '2027-03-15');

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 10]);

    $date = app(CenterAccessQuery::class)($center->fresh())['deletion_date'];

    expect($date->toDateString())->toBe('2027-06-26');
});

test('the exemption removes the warning, and a new one comes before the new date', function () {
    $center = warnCenter('Exempt', '2027-03-17');

    warnRun();
    expect(warnings())->toBe(1);

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 30]);
    expect(warnings())->toBe(0);

    // The new date is 2027-07-16: warned three days before.
    $this->travelTo('2027-07-12 10:00:00');
    warnRun();
    expect(warnings())->toBe(0);

    $this->travelTo('2027-07-13 10:00:00');
    warnRun();
    expect(warnings())->toBe(1);
});

test('a center that paid once cannot be exempted', function () {
    $center = warnCenter('Paid', '2027-03-17');
    Subscription::factory()->between('2026-01-01', '2026-02-01')->create(['organization_id' => $center->id, 'plan_id' => Plan::factory(), 'billing_day' => 1]);

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 10])->assertRedirect();

    expect($center->fresh()->deletion_exempt_until)->toBeNull();
});

test('the exemption days are validated', function (mixed $days) {
    $center = warnCenter('Soon', '2027-03-17');

    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => $days])->assertSessionHasErrors('days');

    expect($center->fresh()->deletion_exempt_until)->toBeNull();
})->with([0, 366, 'abc', null]);

test('removing the exemption brings back the normal date', function () {
    $center = warnCenter('Soon', '2027-03-17');
    $this->actingAs($this->admin)->post(route('admin.deletions.exempt', $center), ['days' => 60]);

    $this->delete(route('admin.deletions.unexempt', $center))->assertRedirect();

    expect($center->fresh()->deletion_exempt_until)->toBeNull();

    // Not exempt any more: a second removal changes nothing and reports it.
    $this->delete(route('admin.deletions.unexempt', $center))->assertRedirect();
});

test('the warning notification opens the deletions list and carries the whatsapp link', function () {
    warnCenter('Soon', '2027-03-17');
    warnRun();

    $notification = AdminNotification::query()->where('type', AdminNotificationType::DELETION_WARNING)->firstOrFail();

    $this->actingAs($this->admin)->get(route('admin.notifications.index'))->assertInertia(function (Assert $page) {
        $item = $page->toArray()['props']['notifications']['data'][0];

        expect($item['type'])->toBe('deletion_warning')
            ->and($item['message'])->toContain('Soon')->toContain('2027-06-17')
            ->and($item['whatsapp_url'])->toStartWith('https://wa.me/201012345678?text=');
    });

    $this->get(route('admin.notifications.show', $notification))->assertRedirect(route('admin.deletions.index'));

    expect($notification->fresh()->isRead())->toBeTrue();
});

test('the warning is scheduled every day at 09:00 Cairo time', function () {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toMatch('/0\s+9 \* \* \*\s+php artisan organizations:notify-upcoming-deletions/');
});
