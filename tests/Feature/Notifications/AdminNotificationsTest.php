<?php

use App\Actions\Notifications\NotifyTrialStarted;
use App\Enums\AdminNotificationType;
use App\Enums\OrganizationType;
use App\Models\AdminNotification;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

function notifDay(int $offset): string
{
    return today()->addDays($offset)->toDateString();
}

function notifCenter(string $name = 'Alpha Center', ?string $email = null): Organization
{
    $center = Organization::factory()->create(['name' => $name]);

    User::factory()->create([
        'organization_id' => $center->id,
        'name' => 'Omar Owner',
        'email' => $email ?? fake()->unique()->safeEmail(),
        'phone' => '01012345678',
    ]);

    return $center;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function notifTrial(Organization $center, Plan $plan, int $from, int $to, array $attributes = []): Subscription
{
    return Subscription::factory()->trial()->between(notifDay($from), notifDay($to))->create([
        'organization_id' => $center->id,
        'plan_id' => $plan->id,
        ...$attributes,
    ]);
}

function notifPaidMonth(Organization $center, Plan $plan, int $from, int $to): Subscription
{
    return Subscription::factory()->between(notifDay($from), notifDay($to))->create([
        'organization_id' => $center->id,
        'plan_id' => $plan->id,
    ]);
}

/**
 * @return array<string, string>
 */
function notifSignUp(): array
{
    return [
        'organization_name' => 'مركز النور',
        'organization_type' => OrganizationType::CENTER->value,
        'name' => 'Nour Owner',
        'email' => 'nour@example.com',
        'phone' => '01098765432',
        'password' => 'password',
        'password_confirmation' => 'password',
    ];
}

beforeEach(function () {
    $this->plan = Plan::factory()->default()->create(['name' => 'Basic', 'trial_days' => 14]);
});

// Creation

test('a sign-up tells the super admin about the new trial with the owner and the plan', function () {
    $this->post(route('register.store'), notifSignUp());

    $notification = AdminNotification::query()->sole();

    expect($notification->type)->toBe(AdminNotificationType::TRIAL_STARTED)
        ->and($notification->organization_id)->toBe(Organization::query()->sole()->id)
        ->and($notification->organization_name)->toBe('مركز النور')
        ->and($notification->read_at)->toBeNull()
        ->and($notification->data)->toMatchArray([
            'plan_name' => 'Basic',
            'trial_days' => 14,
            'ends_at' => notifDay(14),
            'owner' => ['name' => 'Nour Owner', 'email' => 'nour@example.com', 'phone' => '01098765432'],
        ]);
});

test('the chosen plan is the one named in the notification', function () {
    $pro = Plan::factory()->create(['name' => 'Pro', 'trial_days' => 30]);

    $this->post(route('register.store'), [...notifSignUp(), 'plan_id' => (string) $pro->id]);

    expect(AdminNotification::query()->sole()->data)->toMatchArray(['plan_name' => 'Pro', 'trial_days' => 30]);
});

test('a sign-up that fails validation creates no notification', function () {
    $this->post(route('register.store'), [...notifSignUp(), 'email' => 'not-an-email']);

    expect(AdminNotification::query()->count())->toBe(0);
});

test('a sign-up without any plan starts no trial and no notification', function () {
    Plan::query()->delete();

    $this->post(route('register.store'), notifSignUp());

    expect(AdminNotification::query()->count())->toBe(0);
});

test('the same center never produces the same notification twice', function () {
    $center = notifCenter();
    $trial = notifTrial($center, $this->plan, 0, 14);

    app(NotifyTrialStarted::class)->handle($center, $trial);
    app(NotifyTrialStarted::class)->handle($center, $trial);

    expect(AdminNotification::query()->count())->toBe(1);
});

// The daily job for ended trials

test('the daily job notifies a trial that ended without a paid month', function () {
    $center = notifCenter('Alpha Center', 'omar@example.com');
    notifTrial($center, $this->plan, -20, -6);

    $this->artisan('subscriptions:notify-ended-trials')->expectsOutput('Notifications created: 1')->assertSuccessful();

    $notification = AdminNotification::query()->sole();

    expect($notification->type)->toBe(AdminNotificationType::TRIAL_ENDED)
        ->and($notification->organization_id)->toBe($center->id)
        ->and($notification->organization_name)->toBe('Alpha Center')
        ->and($notification->data)->toMatchArray([
            'plan_name' => 'Basic',
            'ended_on' => notifDay(-6),
            'owner' => ['name' => 'Omar Owner', 'email' => 'omar@example.com', 'phone' => '01012345678'],
        ]);
});

test('a trial is over on its end date but still running the day before', function (int $endsIn, int $expected) {
    notifTrial(notifCenter(), $this->plan, -14, $endsIn);

    $this->artisan('subscriptions:notify-ended-trials');

    expect(AdminNotification::query()->count())->toBe($expected);
})->with([
    'ends today' => [0, 1],
    'ended yesterday' => [-1, 1],
    'ends tomorrow' => [1, 0],
    'ends in a week' => [7, 0],
]);

test('running the job twice creates one notification per center', function () {
    notifTrial(notifCenter(), $this->plan, -20, -6);

    $this->artisan('subscriptions:notify-ended-trials')->expectsOutput('Notifications created: 1');
    $this->artisan('subscriptions:notify-ended-trials')->expectsOutput('Notifications created: 0');

    expect(AdminNotification::query()->count())->toBe(1);
});

test('every center whose trial ended gets its own notification', function () {
    notifTrial(notifCenter('Alpha'), $this->plan, -20, -6);
    notifTrial(notifCenter('Beta'), $this->plan, -30, -16);
    notifTrial(notifCenter('Gamma'), $this->plan, -3, 11);

    $this->artisan('subscriptions:notify-ended-trials')->expectsOutput('Notifications created: 2');

    expect(AdminNotification::query()->pluck('organization_name')->sort()->values()->all())->toBe(['Alpha', 'Beta']);
});

test('a center that paid is never told as a trial that ended', function (int $paidFrom, int $paidTo) {
    $center = notifCenter();
    notifTrial($center, $this->plan, -60, -46);
    notifPaidMonth($center, $this->plan, $paidFrom, $paidTo);

    $this->artisan('subscriptions:notify-ended-trials');

    expect(AdminNotification::query()->count())->toBe(0);
})->with([
    'a paid month is running' => [-10, 20],
    'its paid month ended' => [-45, -15],
]);

test('a cancelled trial is not an ended trial', function () {
    notifTrial(notifCenter(), $this->plan, -20, -6, ['status' => 'cancelled', 'cancelled_at' => now()]);

    $this->artisan('subscriptions:notify-ended-trials');

    expect(AdminNotification::query()->count())->toBe(0);
});

test('a center with no trial at all is not notified', function () {
    notifCenter();

    $this->artisan('subscriptions:notify-ended-trials');

    expect(AdminNotification::query()->count())->toBe(0);
});

test('the job is scheduled every day', function () {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toContain('subscriptions:notify-ended-trials')->toContain('30 1 * * *');
});

// The administration screens

test('the list shows the newest first with the owner and the message', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $old = AdminNotification::factory()->create(['organization_name' => 'Old Center', 'created_at' => now()->subDays(2)]);
    $new = AdminNotification::factory()->ofType(AdminNotificationType::TRIAL_ENDED)->create(['organization_name' => 'New Center', 'created_at' => now()]);

    $this->get(route('admin.notifications.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/notifications/Index')
        ->has('notifications.data', 2)
        ->where('notifications.data.0.id', $new->id)
        ->where('notifications.data.0.type', 'trial_ended')
        ->where('notifications.data.0.message', __('admin_notifications.messages.trial_ended', ['center' => 'New Center', 'plan' => 'Basic']))
        ->where('notifications.data.0.owner.phone', '01012345678')
        ->where('notifications.data.0.is_read', false)
        ->where('notifications.data.1.id', $old->id)
        ->where('filters.status', 'all'));
});

test('an ended trial comes with a whatsapp link to the owner and the other types do not', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ended = AdminNotification::factory()->ofType(AdminNotificationType::TRIAL_ENDED)->create(['organization_name' => 'Alpha Center', 'created_at' => now()]);
    AdminNotification::factory()->create(['created_at' => now()->subDay()]);

    $text = __('admin_notifications.trial_ended_whatsapp', ['center' => 'Alpha Center']);

    $this->get(route('admin.notifications.index'))->assertInertia(fn (Assert $page) => $page
        ->where('notifications.data.0.id', $ended->id)
        ->where('notifications.data.0.whatsapp_url', 'https://wa.me/201012345678?text='.rawurlencode($text))
        ->where('notifications.data.1.whatsapp_url', null));
});

test('an ended trial without an owner phone has no whatsapp link', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    AdminNotification::factory()->ofType(AdminNotificationType::TRIAL_ENDED)->create(['data' => ['plan_name' => 'Basic', 'owner' => null]]);

    $this->get(route('admin.notifications.index'))->assertInertia(fn (Assert $page) => $page->where('notifications.data.0.whatsapp_url', null));
});

test('the list can show only the unread or only the read', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $unread = AdminNotification::factory()->create();
    $read = AdminNotification::factory()->read()->create();

    $this->get(route('admin.notifications.index', ['status' => 'unread']))->assertInertia(fn (Assert $page) => $page
        ->has('notifications.data', 1)
        ->where('notifications.data.0.id', $unread->id));

    $this->get(route('admin.notifications.index', ['status' => 'read']))->assertInertia(fn (Assert $page) => $page
        ->has('notifications.data', 1)
        ->where('notifications.data.0.id', $read->id)
        ->where('notifications.data.0.is_read', true));
});

test('an unknown status is refused', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.notifications.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
});

test('the list is paged', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    AdminNotification::factory()->count(23)->create();

    $this->get(route('admin.notifications.index'))->assertInertia(fn (Assert $page) => $page
        ->has('notifications.data', 20)
        ->where('notifications.meta.total', 23));
});

test('the sidebar counter is the number of unread notifications', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    AdminNotification::factory()->count(2)->create();
    AdminNotification::factory()->read()->create();

    $this->get(route('admin.index'))->assertInertia(fn (Assert $page) => $page->where('adminNotifications.unread', 2));
});

test('a center never receives the counter', function () {
    $this->actingAs(User::factory()->create());
    AdminNotification::factory()->create();

    $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('adminNotifications', null));
});

test('opening a notification marks it read and leads to its center', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $center = Organization::factory()->create();
    $notification = AdminNotification::factory()->create(['organization_id' => $center->id]);

    $this->get(route('admin.notifications.show', $notification))->assertRedirect(route('admin.organizations.show', $center));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('opening the notification of a deleted center returns to the list', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $notification = AdminNotification::factory()->ofType(AdminNotificationType::CENTER_DELETED)->create(['organization_id' => null, 'organization_name' => 'Gone Center']);

    $this->get(route('admin.notifications.show', $notification))->assertRedirect(route('admin.notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('a notification keeps the name of a center that was deleted', function () {
    $center = Organization::factory()->create(['name' => 'Soon Gone']);
    $notification = AdminNotification::factory()->create(['organization_id' => $center->id, 'organization_name' => 'Soon Gone']);

    $center->delete();

    expect($notification->fresh()->organization_id)->toBeNull()
        ->and($notification->fresh()->organization_name)->toBe('Soon Gone');
});

test('one notification can be marked read and keeps its first read date', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $notification = AdminNotification::factory()->create();

    $this->travelTo(now()->subDay());
    $this->patch(route('admin.notifications.read', $notification))->assertRedirect();
    $first = $notification->fresh()->read_at;

    $this->travelBack();
    $this->patch(route('admin.notifications.read', $notification))->assertRedirect();

    expect($first)->not->toBeNull()->and($notification->fresh()->read_at->equalTo($first))->toBeTrue();
});

test('marking all as read changes every unread one and nothing else', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    AdminNotification::factory()->count(3)->create();
    $earlier = now()->subDays(2)->startOfSecond();
    $alreadyRead = AdminNotification::factory()->create(['read_at' => $earlier]);

    $this->patch(route('admin.notifications.read-all'))->assertRedirect();

    expect(AdminNotification::query()->unread()->count())->toBe(0)
        ->and($alreadyRead->fresh()->read_at->equalTo($earlier))->toBeTrue();
});

test('only the super admin reaches the notifications', function () {
    $notification = AdminNotification::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->get(route('admin.notifications.index'))->assertForbidden();
    $this->get(route('admin.notifications.show', $notification))->assertForbidden();
    $this->patch(route('admin.notifications.read', $notification))->assertForbidden();
    $this->patch(route('admin.notifications.read-all'))->assertForbidden();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('guests are sent to the login', function () {
    $this->get(route('admin.notifications.index'))->assertRedirect(route('login'));
});
