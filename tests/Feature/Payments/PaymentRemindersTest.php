<?php

use App\Actions\Messages\PreparePaymentReminders;
use App\Enums\ChargeKind;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
});

function remindersTestCharge(int $dueInDays, string $name = 'Omar'): Charge
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, 'name' => $name]);
    $student->guardians()->attach(
        Guardian::factory()->create(['organization_id' => test()->owner->organization_id, 'phone' => Guardian::toE164('010'.fake()->unique()->numerify('########'))])->id,
        ['is_primary' => true],
    );
    $enrollment = Enrollment::create(['student_id' => $student->id, 'group_id' => test()->group->id, 'started_at' => today()->subYear()]);

    return Charge::create([
        'enrollment_id' => $enrollment->id,
        'kind' => ChargeKind::MONTHLY,
        'period' => today()->startOfMonth()->subMonth(),
        'amount' => 30000,
        'due_date' => today()->addDays($dueInDays),
    ]);
}

function remindersTestPay(Charge $charge, string $amount): void
{
    test()->post(route('charges.payments.store', $charge), ['amount' => $amount, 'method' => 'cash']);
}

test('reminders go out 3 days before, on the due date and 2 days after', function () {
    foreach ([3, 0, -2] as $days) {
        remindersTestCharge($days, "Day{$days}");
    }
    remindersTestCharge(5, 'TooEarly');
    remindersTestCharge(-1, 'OneDayLate');
    remindersTestCharge(-3, 'ThreeDaysLate');

    $prepared = app(PreparePaymentReminders::class)->handle();

    expect($prepared)->toBe(3)
        ->and(Message::query()->pluck('student_id')->sort()->values()->all())->toBe(
            Student::query()->whereIn('name', ['Day3', 'Day0', 'Day-2'])->pluck('id')->sort()->values()->all(),
        )
        ->and(Message::query()->where('type', MessageType::PAYMENT_REMINDER)->count())->toBe(3);
});

test('running it again the same day adds nothing', function () {
    remindersTestCharge(0);

    app(PreparePaymentReminders::class)->handle();
    $again = app(PreparePaymentReminders::class)->handle();

    expect($again)->toBe(0)->and(Message::query()->count())->toBe(1);
});

test('a charge gets a new reminder at each stage', function () {
    $charge = remindersTestCharge(3);

    app(PreparePaymentReminders::class)->handle(today());
    app(PreparePaymentReminders::class)->handle(today()->addDays(3));
    app(PreparePaymentReminders::class)->handle(today()->addDays(5));

    expect(Message::query()->where('charge_id', $charge->id)->count())->toBe(3);
});

test('the intervals can be changed per center', function () {
    $this->owner->organization->update(['settings' => ['reminders' => ['before_days' => 5, 'after_days' => 1]]]);
    remindersTestCharge(5, 'Before5');
    remindersTestCharge(3, 'Before3');
    remindersTestCharge(-1, 'After1');
    remindersTestCharge(-2, 'After2');

    app(PreparePaymentReminders::class)->handle();

    expect(Message::query()->count())->toBe(2);
});

test('a center that switched payment reminders off gets none', function () {
    $this->owner->organization->update(['settings' => ['notifications' => ['payment_reminder' => false]]]);
    remindersTestCharge(0);

    expect(app(PreparePaymentReminders::class)->handle())->toBe(0)->and(Message::query()->count())->toBe(0);
});

test('paid charges get no reminder and paying in full removes the unopened ones', function () {
    $paid = remindersTestCharge(0, 'Paid');
    remindersTestPay($paid, '300');
    $later = remindersTestCharge(0, 'Later');

    app(PreparePaymentReminders::class)->handle();
    expect(Message::query()->count())->toBe(1);

    remindersTestPay($later, '300');

    expect(Message::query()->count())->toBe(0);
});

test('a partial payment keeps the reminder and a message already opened stays after full payment', function () {
    $charge = remindersTestCharge(0);
    app(PreparePaymentReminders::class)->handle();

    remindersTestPay($charge, '100');
    expect(Message::query()->count())->toBe(1);

    Message::query()->update(['status' => MessageStatus::OPENED->value]);
    remindersTestPay($charge, '200');

    expect(Message::query()->sole()->status)->toBe(MessageStatus::OPENED);
});

test('an unopened reminder follows the amount still owed', function () {
    $charge = remindersTestCharge(0);
    app(PreparePaymentReminders::class)->handle();
    expect(Message::query()->sole()->body)->toContain('300');

    remindersTestPay($charge, '100');
    app(PreparePaymentReminders::class)->handle();

    expect(Message::query()->sole()->body)->toContain('200');
});

test('a reminder rewritten by hand is not overwritten', function () {
    $charge = remindersTestCharge(0);
    app(PreparePaymentReminders::class)->handle();
    Message::query()->update(['body' => 'Mine', 'body_edited' => true]);

    remindersTestPay($charge, '100');
    app(PreparePaymentReminders::class)->handle();

    expect(Message::query()->sole()->body)->toBe('Mine');
});

test('opted-out guardians get a skipped row only', function () {
    remindersTestCharge(0);
    Guardian::query()->update(['opted_out_at' => now()]);

    $prepared = app(PreparePaymentReminders::class)->handle();

    expect($prepared)->toBe(0)->and(Message::query()->sole()->status)->toBe(MessageStatus::SKIPPED);
});

test('the command prepares the reminders of every center', function () {
    remindersTestCharge(0);

    $other = User::factory()->create();
    $otherGroup = Group::factory()->create(['organization_id' => $other->organization_id]);
    $otherStudent = Student::factory()->create(['organization_id' => $other->organization_id]);
    $otherStudent->guardians()->attach(Guardian::factory()->create(['organization_id' => $other->organization_id])->id, ['is_primary' => true]);
    $enrollment = new Enrollment(['student_id' => $otherStudent->id, 'group_id' => $otherGroup->id, 'started_at' => today()->subYear()]);
    $enrollment->organization_id = $other->organization_id;
    $enrollment->save();
    $charge = new Charge(['enrollment_id' => $enrollment->id, 'kind' => ChargeKind::MONTHLY, 'period' => today()->startOfMonth(), 'amount' => 10000, 'due_date' => today()]);
    $charge->organization_id = $other->organization_id;
    $charge->save();

    // The scheduler has no signed-in user, so each center is handled explicitly.
    app('auth')->forgetGuards();

    $this->artisan('charges:remind')->assertSuccessful();

    expect(Message::query()->withoutGlobalScopes()->where('organization_id', $this->owner->organization_id)->count())->toBe(1)
        ->and(Message::query()->withoutGlobalScopes()->where('organization_id', $other->organization_id)->count())->toBe(1)
        ->and(Organization::query()->count())->toBe(2);
});
