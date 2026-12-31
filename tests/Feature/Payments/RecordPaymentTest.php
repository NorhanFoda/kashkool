<?php

use App\Actions\Payments\RecordPayment;
use App\Enums\ChargeKind;
use App\Enums\PaymentMethod;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    // Mid-month: near month end the charges page opens next month's charge too, which these tests do not expect.
    $this->travelTo(now()->startOfMonth()->addDays(10));
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->charge = paymentsTestCharge($this->owner->organization_id);
});

function paymentsTestCharge(int $organizationId, int $amount = 30000): Charge
{
    $group = new Group(['name' => 'Math', 'subject' => 'Math', 'fee_type' => 'monthly', 'fee_amount' => $amount, 'due_day' => 1, 'starts_on' => today(), 'term_months' => 3]);
    $group->organization_id = $organizationId;
    $group->save();

    $student = new Student(['name' => 'Student '.$organizationId]);
    $student->organization_id = $organizationId;
    $student->save();

    $enrollment = new Enrollment(['student_id' => $student->id, 'group_id' => $group->id, 'started_at' => today()]);
    $enrollment->organization_id = $organizationId;
    $enrollment->save();

    $charge = new Charge(['enrollment_id' => $enrollment->id, 'kind' => ChargeKind::MONTHLY, 'period' => today()->startOfMonth(), 'amount' => $amount, 'due_date' => today()->addMonth()]);
    $charge->organization_id = $organizationId;
    $charge->save();

    return $charge;
}

function paymentsTestPay(Charge $charge, array $data = []): TestResponse
{
    return test()->post(route('charges.payments.store', $charge), [
        'amount' => '300',
        'discount' => '',
        'method' => 'cash',
        ...$data,
    ]);
}

test('a full payment is stored in piasters and opens the receipt', function () {
    $response = paymentsTestPay($this->charge);

    $payment = Payment::query()->sole();

    $response->assertRedirect(route('payments.show', $payment));
    expect($payment->amount)->toBe(30000)
        ->and($payment->discount)->toBe(0)
        ->and($payment->method)->toBe(PaymentMethod::CASH)
        ->and($payment->receipt_no)->toBe('000001')
        ->and($payment->received_by)->toBe($this->owner->id)
        ->and($payment->organization_id)->toBe($this->owner->organization_id);
});

test('partial payments add up until the charge is settled', function () {
    paymentsTestPay($this->charge, ['amount' => '100'])->assertRedirect();
    paymentsTestPay($this->charge, ['amount' => '150.50'])->assertRedirect();

    $this->get(route('charges.index', ['filter' => 'open']))
        ->assertInertia(fn ($page) => $page
            ->has('charges.data', 1)
            ->where('charges.data.0.paid', 250.5)
            ->where('charges.data.0.balance', 49.5)
            ->where('charges.data.0.status', 'partial'));

    paymentsTestPay($this->charge, ['amount' => '49.50'])->assertRedirect();

    $this->get(route('charges.index', ['filter' => 'open']))->assertInertia(fn ($page) => $page->has('charges.data', 0));
    $this->get(route('charges.index', ['filter' => 'settled']))
        ->assertInertia(fn ($page) => $page->has('charges.data', 1)->where('charges.data.0.status', 'paid'));
});

test('a discount settles part of the charge like money does', function () {
    paymentsTestPay($this->charge, ['amount' => '250', 'discount' => '50'])->assertRedirect();

    $this->get(route('charges.index', ['filter' => 'settled']))
        ->assertInertia(fn ($page) => $page
            ->has('charges.data', 1)
            ->where('charges.data.0.discount', 50)
            ->where('charges.data.0.balance', 0));
});

test('a payment above what is left is refused', function () {
    paymentsTestPay($this->charge, ['amount' => '250']);

    paymentsTestPay($this->charge, ['amount' => '60'])->assertRedirect();
    paymentsTestPay($this->charge, ['amount' => '40', 'discount' => '20'])->assertRedirect();

    expect(Payment::query()->count())->toBe(1);
});

test('a payment of nothing is refused', function () {
    paymentsTestPay($this->charge, ['amount' => '0', 'discount' => ''])->assertRedirect();

    expect(Payment::query()->count())->toBe(0);
});

test('the amount and the method are validated', function (array $data, string $field) {
    paymentsTestPay($this->charge, $data)->assertSessionHasErrors($field);
})->with([
    'missing amount' => [['amount' => ''], 'amount'],
    'negative amount' => [['amount' => '-5'], 'amount'],
    'text amount' => [['amount' => 'abc'], 'amount'],
    'negative discount' => [['discount' => '-1'], 'discount'],
    'unknown method' => [['method' => 'cheque'], 'method'],
    'future date' => [['paid_at' => '2999-01-01'], 'paid_at'],
]);

test('receipt numbers run one after the other', function () {
    paymentsTestPay($this->charge, ['amount' => '100']);
    paymentsTestPay($this->charge, ['amount' => '100']);

    expect(Payment::query()->orderBy('id')->pluck('receipt_no')->all())->toBe(['000001', '000002']);
});

test('every center numbers its own receipts and keeps them unique', function () {
    paymentsTestPay($this->charge, ['amount' => '100']);

    $other = User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]);
    $this->actingAs($other);
    $otherCharge = paymentsTestCharge($other->organization_id);

    $payment = app(RecordPayment::class)->handle($otherCharge, 10000, 0, PaymentMethod::CASH, now(), $other);

    expect($payment->receipt_no)->toBe('000001');
});

test('the paid date can be set to an earlier day', function () {
    paymentsTestPay($this->charge, ['paid_at' => today()->subDays(3)->toDateString()]);

    expect(Payment::query()->sole()->paid_at->toDateString())->toBe(today()->subDays(3)->toDateString());
});

test('the receipt shows the payment and what is left', function () {
    paymentsTestPay($this->charge, ['amount' => '100']);
    $payment = Payment::query()->sole();

    $this->get(route('payments.show', $payment))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('payments/Show')
            ->where('payment.receipt_no', '000001')
            ->where('payment.amount', 100)
            ->where('payment.balance', 200)
            ->where('payment.charge_amount', 300)
            ->where('payment.center_name', $this->owner->organization->name));
});

test('another center can neither pay nor see a charge or receipt', function () {
    paymentsTestPay($this->charge, ['amount' => '100']);
    $payment = Payment::query()->sole();

    $other = User::factory()->create(['organization_id' => Organization::factory()->withTrial(3650)->create()->id]);
    $this->actingAs($other);

    paymentsTestPay($this->charge)->assertNotFound();
    $this->get(route('payments.show', $payment))->assertNotFound();
    $this->get(route('charges.index', ['filter' => 'all']))->assertInertia(fn ($page) => $page->has('charges.data', 0));
});

test('guests are sent to the login page', function () {
    app('auth')->forgetGuards();

    $this->get(route('charges.index'))->assertRedirect(route('login'));
    $this->post(route('charges.payments.store', $this->charge), [])->assertRedirect(route('login'));
    $this->get(route('payments.show', 1))->assertRedirect(route('login'));
});
