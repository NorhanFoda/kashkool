<?php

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
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
});

/**
 * A charge of a new student in the group (or the given one), due the given number of days from today (negative = late).
 */
function overdueTestCharge(int $dueInDays, int $amount = 30000, ?Group $group = null, string $name = 'Omar', bool $guardian = true): Charge
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, 'name' => $name]);

    if ($guardian) {
        $student->guardians()->attach(
            Guardian::factory()->create(['organization_id' => test()->owner->organization_id, 'phone' => Guardian::toE164('010'.fake()->unique()->numerify('########'))])->id,
            ['is_primary' => true],
        );
    }

    $enrollment = Enrollment::create(['student_id' => $student->id, 'group_id' => ($group ?? test()->group)->id, 'started_at' => today()->subYear()]);

    return Charge::create([
        'enrollment_id' => $enrollment->id,
        'kind' => ChargeKind::MONTHLY,
        'period' => today()->startOfMonth()->subMonth(),
        'amount' => $amount,
        'due_date' => today()->addDays($dueInDays),
    ]);
}

/**
 * The student names of the overdue list for the given filters, in the order shown.
 *
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function overdueTestNames(array $query): array
{
    $names = [];

    test()->get(route('overdue.index', $query))->assertInertia(function (Assert $page) use (&$names): void {
        $page->where('charges.data', function ($rows) use (&$names): bool {
            $names = collect($rows)->pluck('student_name')->values()->all();

            return true;
        });
    });

    return $names;
}

test('only unpaid charges past their due date are overdue', function () {
    overdueTestCharge(-3, name: 'Late');
    overdueTestCharge(0, name: 'DueToday');
    overdueTestCharge(5, name: 'Future');
    $paid = overdueTestCharge(-10, name: 'Paid');
    test()->post(route('charges.payments.store', $paid), ['amount' => '300', 'method' => 'cash']);

    $this->get(route('overdue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('overdue/Index')
            ->has('charges.data', 1)
            ->where('charges.data.0.student_name', 'Late')
            ->where('charges.data.0.days_late', 3)
            ->where('summary.count', 1)
            ->where('summary.total', 300));
});

test('a partly paid charge is overdue for what is left', function () {
    $charge = overdueTestCharge(-5);
    test()->post(route('charges.payments.store', $charge), ['amount' => '100', 'method' => 'cash']);

    $this->get(route('overdue.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('charges.data.0.balance', 200)
            ->where('summary.total', 200));
});

test('the list is sorted by amount or by days late', function () {
    overdueTestCharge(-2, 50000, name: 'Big');
    overdueTestCharge(-20, 10000, name: 'Old');
    overdueTestCharge(-9, 20000, name: 'Middle');

    expect(overdueTestNames([]))->toBe(['Big', 'Middle', 'Old'])
        ->and(overdueTestNames(['sort' => 'days']))->toBe(['Old', 'Middle', 'Big']);
});

test('the list can be narrowed by age band', function () {
    overdueTestCharge(-3, name: 'Week');
    overdueTestCharge(-7, name: 'WeekEdge');
    overdueTestCharge(-8, name: 'MonthStart');
    overdueTestCharge(-30, name: 'MonthEdge');
    overdueTestCharge(-31, name: 'Older');

    $names = fn (string $age) => overdueTestNames(['age' => $age, 'sort' => 'days']);

    expect($names('week'))->toBe(['WeekEdge', 'Week'])
        ->and($names('month'))->toBe(['MonthEdge', 'MonthStart'])
        ->and($names('older'))->toBe(['Older'])
        ->and($names('all'))->toHaveCount(5);
});

test('the list can be narrowed to one group', function () {
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Arabic']);
    overdueTestCharge(-3, name: 'InMath');
    overdueTestCharge(-3, group: $other, name: 'InArabic');

    $this->get(route('overdue.index', ['group_id' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('charges.data', 1)
            ->where('charges.data.0.student_name', 'InArabic')
            ->where('summary.count', 2));
});

test('another center never sees these charges', function () {
    overdueTestCharge(-3);
    $other = User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]);
    $this->actingAs($other);

    $this->get(route('overdue.index'))
        ->assertInertia(fn (Assert $page) => $page->has('charges.data', 0)->where('summary.total', 0));
});

test('one tap prepares a reminder for every guardian of the student', function () {
    $charge = overdueTestCharge(-4, 30000, name: 'Omar');
    $second = Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => Guardian::toE164('01122223333')]);
    $charge->enrollment->student->guardians()->attach($second->id);

    $this->post(route('charges.reminders.store', $charge))
        ->assertRedirect(route('messages.index', ['type' => 'payment_reminder']));

    $messages = Message::query()->get();

    expect($messages)->toHaveCount(2)
        ->and($messages->every(fn (Message $message) => $message->type === MessageType::PAYMENT_REMINDER && $message->status === MessageStatus::PREPARED))->toBeTrue()
        ->and($messages->first()->charge_id)->toBe($charge->id)
        ->and($messages->first()->student_id)->toBe($charge->enrollment->student_id)
        ->and($messages->first()->body)->toContain('Omar')->toContain('Math')->toContain('300')->toContain($charge->due_date->format('d/m/Y'))
        ->and($messages->first()->whatsappUrl())->toStartWith('https://wa.me/');
});

test('tapping again the same day gives the same messages', function () {
    $charge = overdueTestCharge(-4);

    $this->post(route('charges.reminders.store', $charge));
    $this->post(route('charges.reminders.store', $charge));

    expect(Message::query()->count())->toBe(1);
});

test('an opted-out guardian gets a skipped row and nothing to send', function () {
    $charge = overdueTestCharge(-4);
    Guardian::query()->update(['opted_out_at' => now()]);

    $this->post(route('charges.reminders.store', $charge))->assertRedirect();

    expect(Message::query()->sole()->status)->toBe(MessageStatus::SKIPPED);
});

test('a charge paid in full prepares nothing', function () {
    $charge = overdueTestCharge(-4);
    $this->post(route('charges.payments.store', $charge), ['amount' => '300', 'method' => 'cash']);

    $this->post(route('charges.reminders.store', $charge))->assertRedirect();

    expect(Message::query()->count())->toBe(0);
});

test('a student without a guardian prepares nothing', function () {
    $charge = overdueTestCharge(-4, guardian: false);

    $this->post(route('charges.reminders.store', $charge))->assertRedirect();

    expect(Message::query()->count())->toBe(0);
});

test('a reminder shows up on the messages page and its text can be reset', function () {
    $charge = overdueTestCharge(-4);
    $this->post(route('charges.reminders.store', $charge));
    $message = Message::query()->sole();

    $this->patch(route('messages.body.update', $message), ['body' => 'Custom text']);
    expect($message->fresh()->body)->toBe('Custom text');

    $this->delete(route('messages.body.destroy', $message))->assertRedirect();

    expect($message->fresh()->body)->toContain('Omar')->and($message->fresh()->body_edited)->toBeFalse();

    $this->get(route('messages.index', ['type' => 'payment_reminder']))
        ->assertInertia(fn (Assert $page) => $page->has('messages.data', 1)->where('messages.data.0.type', 'payment_reminder'));
});

test('another center cannot send a reminder for this charge', function () {
    $charge = overdueTestCharge(-4);
    $other = User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]);
    $this->actingAs($other);

    $this->post(route('charges.reminders.store', $charge))->assertNotFound();
});

test('guests are sent to the login page', function () {
    $charge = overdueTestCharge(-4);
    app('auth')->forgetGuards();

    $this->get(route('overdue.index'))->assertRedirect(route('login'));
    $this->post(route('charges.reminders.store', $charge))->assertRedirect(route('login'));
});
