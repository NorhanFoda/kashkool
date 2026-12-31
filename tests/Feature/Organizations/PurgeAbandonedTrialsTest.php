<?php

use App\Enums\AdminNotificationType;
use App\Enums\SubscriptionStatus;
use App\Models\AdminNotification;
use App\Models\Exam;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use App\Queries\Subscriptions\CenterAccessQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Fixed day, so "three months after the trial" is exact whatever day the tests run.
    $this->travelTo('2027-06-15 10:00:00');
    Storage::fake(Exam::PAPER_DISK);
});

/**
 * A center whose only period is a trial that ended on the given day (Y-m-d).
 *
 * @param  array<string, mixed>  $trialAttributes
 */
function purgeCenter(string $name, string $trialEnd, array $trialAttributes = []): Organization
{
    $center = Organization::factory()->create(['name' => $name]);

    User::factory()->create(['organization_id' => $center->id, 'name' => 'Omar Owner', 'phone' => '01012345678']);

    Subscription::factory()->trial()->between(CarbonImmutable::parse($trialEnd)->subDays(14)->toDateString(), $trialEnd)->create([
        'organization_id' => $center->id,
        // Plan names are unique: every center of a test shares the one plan.
        'plan_id' => (Plan::query()->where('name', 'Basic')->first() ?? Plan::factory()->create(['name' => 'Basic']))->id,
        ...$trialAttributes,
    ]);

    return $center;
}

function purgeRun(): void
{
    Artisan::call('organizations:purge-abandoned-trials');
}

test('a trial-only center is deleted three months after its trial ended', function () {
    $center = purgeCenter('Gone Center', '2027-03-15');

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeFalse();
});

test('a center is kept the day before its deletion date', function () {
    $center = purgeCenter('Almost Center', '2027-03-16');

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();
});

test('a center that ever had a paid month is never deleted', function () {
    $center = purgeCenter('Paid Once', '2026-01-01');

    Subscription::factory()->between('2026-02-01', '2026-03-01')->create([
        'organization_id' => $center->id,
        'plan_id' => Plan::factory(),
        'billing_day' => 1,
    ]);

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();
});

test('a suspended center is never deleted', function () {
    $center = purgeCenter('Suspended', '2026-01-01');
    $center->forceFill(['suspended_at' => now()])->save();

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();
});

test('a center that is subscribed today is never deleted', function () {
    $center = purgeCenter('Back Again', '2026-01-01');

    Subscription::factory()->trial()->between('2027-06-01', '2027-07-01')->create([
        'organization_id' => $center->id,
        'plan_id' => Plan::factory(),
    ]);

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();
});

test('a center with no period at all is never deleted', function () {
    $center = Organization::factory()->create();

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();
});

test('a trial cancelled early counts from the day it was cancelled', function () {
    $center = purgeCenter('Cancelled Early', '2027-04-15', [
        'status' => SubscriptionStatus::CANCELLED,
        'cancelled_at' => '2027-03-20 09:00:00',
    ]);

    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();

    $this->travelTo('2027-06-20 10:00:00');
    purgeRun();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeFalse();
});

test('deleting a center removes all of its data and nothing of other centers', function () {
    $gone = purgeCenter('Gone Center', '2027-03-15');
    $kept = purgeCenter('Kept Center', '2027-05-15');

    foreach ([$gone, $kept] as $center) {
        $group = Group::factory()->create(['organization_id' => $center->id]);
        Student::factory()->create(['organization_id' => $center->id]);
        Exam::factory()->create(['organization_id' => $center->id, 'group_id' => $group->id]);
        Storage::disk(Exam::PAPER_DISK)->put("exam-papers/{$center->id}/paper.pdf", 'pdf');
    }

    purgeRun();

    foreach (['users', 'groups', 'students', 'exams', 'subscriptions'] as $table) {
        expect(DB::table($table)->where('organization_id', $gone->id)->count())->toBe(0, $table)
            ->and(DB::table($table)->where('organization_id', $kept->id)->count())->toBeGreaterThan(0, $table);
    }

    Storage::disk(Exam::PAPER_DISK)->assertMissing("exam-papers/{$gone->id}/paper.pdf");
    Storage::disk(Exam::PAPER_DISK)->assertExists("exam-papers/{$kept->id}/paper.pdf");
});

test('the login sessions of the deleted center are removed', function () {
    $center = purgeCenter('Gone Center', '2027-03-15');
    $owner = User::query()->where('organization_id', $center->id)->firstOrFail();

    DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);

    purgeRun();

    expect(DB::table('sessions')->where('id', 'abc')->exists())->toBeFalse();
});

test('a notification keeps the name of the deleted center', function () {
    $center = purgeCenter('Gone Center', '2027-03-15');

    purgeRun();

    $notification = AdminNotification::query()->where('type', AdminNotificationType::CENTER_DELETED)->firstOrFail();

    expect($notification->organization_id)->toBeNull()
        ->and($notification->organization_name)->toBe('Gone Center')
        ->and($notification->data['plan_name'])->toBe('Basic');
});

test('several centers are deleted in one run and each gets its notification', function () {
    purgeCenter('First', '2027-01-01');
    purgeCenter('Second', '2027-02-01');
    purgeCenter('Third', '2027-05-01');

    $this->artisan('organizations:purge-abandoned-trials')->expectsOutput('Centers deleted: 2')->assertSuccessful();

    expect(AdminNotification::query()->where('type', AdminNotificationType::CENTER_DELETED)->count())->toBe(2)
        ->and(Organization::query()->where('name', 'Third')->exists())->toBeTrue();
});

test('running it twice deletes nothing more', function () {
    purgeCenter('Gone Center', '2027-03-15');

    purgeRun();
    $this->artisan('organizations:purge-abandoned-trials')->expectsOutput('Centers deleted: 0')->assertSuccessful();

    expect(AdminNotification::query()->where('type', AdminNotificationType::CENTER_DELETED)->count())->toBe(1);
});

test('the dry run lists the centers without deleting them', function () {
    $center = purgeCenter('Gone Center', '2027-03-15');

    $this->artisan('organizations:purge-abandoned-trials --dry-run')
        ->expectsOutput('Would delete: Gone Center')
        ->expectsOutput('Centers to delete: 1')
        ->assertSuccessful();

    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue()
        ->and(AdminNotification::query()->count())->toBe(0);
});

test('the date on the lock screen is the day the center is deleted', function () {
    $center = purgeCenter('Same Date', '2027-03-20');

    $date = app(CenterAccessQuery::class)($center)['deletion_date'];

    expect($date->toDateString())->toBe('2027-06-20');

    $this->travelTo('2027-06-19 10:00:00');
    purgeRun();
    expect(Organization::query()->whereKey($center->id)->exists())->toBeTrue();

    $this->travelTo('2027-06-20 10:00:00');
    purgeRun();
    expect(Organization::query()->whereKey($center->id)->exists())->toBeFalse();
});

test('the purge is scheduled every day at 02:00 Cairo time', function () {
    Artisan::call('schedule:list');

    // schedule:list pads the cron columns, so the spaces between the fields are not fixed.
    expect(Artisan::output())->toMatch('/0\s+2 \* \* \*\s+php artisan organizations:purge-abandoned-trials/');
});
