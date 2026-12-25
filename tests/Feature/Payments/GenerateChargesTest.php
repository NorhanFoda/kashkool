<?php

use App\Actions\Attendance\MarkAttendance;
use App\Actions\Payments\GenerateMonthlyCharges;
use App\Actions\Payments\RecordPayment;
use App\Enums\AttendanceStatus;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
});

function chargesTestGroup(array $attributes = [], bool $perSession = false): Group
{
    $factory = $perSession ? Group::factory()->perSession() : Group::factory();

    return $factory->create(['organization_id' => test()->owner->organization_id, ...$attributes]);
}

function chargesTestEnroll(Group $group, array $student = [], array $enrollment = []): Enrollment
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, ...$student]);

    return Enrollment::create([
        'student_id' => $student->id,
        'group_id' => $group->id,
        'started_at' => '2026-10-01',
        ...$enrollment,
    ]);
}

test('a monthly fee opens three days before the month ends and is due on the group due day of the next month', function () {
    $group = chargesTestGroup(['fee_amount' => 30000, 'due_day' => 5]);
    chargesTestEnroll($group);

    $created = app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-28'));

    $charge = Charge::query()->sole();

    expect($created)->toBe(1)
        ->and($charge->period->toDateString())->toBe('2026-12-01')
        ->and($charge->amount)->toBe(30000)
        ->and($charge->due_date->toDateString())->toBe('2027-01-05');
});

test('before the new month opens the last opened month is created', function () {
    $group = chargesTestGroup();
    chargesTestEnroll($group);

    app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-20'));

    expect(Charge::query()->sole()->period->toDateString())->toBe('2026-11-01');
});

test('running it again never doubles a charge', function () {
    chargesTestEnroll(chargesTestGroup());

    app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-29'));
    $again = app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-30'));

    expect($again)->toBe(0)->and(Charge::query()->count())->toBe(1);
});

test('a special price is used and an exempt student gets no charge', function () {
    $group = chargesTestGroup(['fee_amount' => 30000]);
    $special = chargesTestEnroll($group, enrollment: ['custom_fee' => 15000]);
    chargesTestEnroll($group, enrollment: ['custom_fee' => 0]);

    app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-29'));

    expect(Charge::query()->count())->toBe(1)
        ->and(Charge::query()->sole()->enrollment_id)->toBe($special->id)
        ->and(Charge::query()->sole()->amount)->toBe(15000);
});

test('per-session groups, inactive students and students who left earlier get no monthly charge', function () {
    $monthly = chargesTestGroup();
    chargesTestEnroll(chargesTestGroup(perSession: true));
    chargesTestEnroll($monthly, ['status' => StudentStatus::INACTIVE]);
    chargesTestEnroll($monthly, enrollment: ['ended_at' => '2026-11-15']);
    $started = chargesTestEnroll($monthly, enrollment: ['started_at' => '2026-12-10']);

    app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-29'));

    expect(Charge::query()->pluck('enrollment_id')->all())->toBe([$started->id]);
});

test('a student who started after the month ended is not charged for it', function () {
    chargesTestEnroll(chargesTestGroup(), enrollment: ['started_at' => '2027-01-02']);

    app(GenerateMonthlyCharges::class)->handle(Carbon::parse('2026-12-29'));

    expect(Charge::query()->count())->toBe(0);
});

test('the command creates the fees of every center', function () {
    $group = chargesTestGroup();
    chargesTestEnroll($group);

    $other = User::factory()->create();
    $otherGroup = Group::factory()->create(['organization_id' => $other->organization_id]);
    $otherStudent = Student::factory()->create(['organization_id' => $other->organization_id]);
    $otherEnrollment = new Enrollment(['student_id' => $otherStudent->id, 'group_id' => $otherGroup->id, 'started_at' => '2026-10-01']);
    $otherEnrollment->organization_id = $other->organization_id;
    $otherEnrollment->save();

    // The scheduler has no signed-in user, so the command has to limit each run to one center itself.
    app('auth')->forgetGuards();
    $this->travelTo(Carbon::parse('2026-12-29'));

    $this->artisan('charges:generate')->assertSuccessful();

    expect(Charge::query()->withoutGlobalScopes()->where('organization_id', $this->owner->organization_id)->count())->toBe(1)
        ->and(Charge::query()->withoutGlobalScopes()->where('organization_id', $other->organization_id)->count())->toBe(1);
});

test('an attended per-session class creates its charge and an absence removes an unpaid one', function () {
    $group = chargesTestGroup(perSession: true);
    $enrollment = chargesTestEnroll($group, enrollment: ['started_at' => today()->subMonth()->toDateString()]);
    $session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);

    $mark = fn (AttendanceStatus $status) => app(MarkAttendance::class)->handle($session, $enrollment->student, $status, $this->owner);

    $mark(AttendanceStatus::PRESENT);

    $charge = Charge::query()->sole();
    expect($charge->amount)->toBe(5000)
        ->and($charge->class_session_id)->toBe($session->id)
        ->and($charge->due_date->toDateString())->toBe(today()->toDateString());

    $mark(AttendanceStatus::LATE);
    expect(Charge::query()->count())->toBe(1);

    $mark(AttendanceStatus::ABSENT);
    expect(Charge::query()->count())->toBe(0);
});

test('a session charge that already has a payment is kept when the student turns out absent', function () {
    $group = chargesTestGroup(perSession: true);
    $enrollment = chargesTestEnroll($group, enrollment: ['started_at' => today()->subMonth()->toDateString()]);
    $session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
    $mark = fn (AttendanceStatus $status) => app(MarkAttendance::class)->handle($session, $enrollment->student, $status, $this->owner);

    $mark(AttendanceStatus::PRESENT);
    app(RecordPayment::class)->handle(Charge::query()->sole(), 5000, 0, PaymentMethod::CASH, now(), $this->owner);
    $mark(AttendanceStatus::ABSENT);

    expect(Charge::query()->count())->toBe(1);
});

test('a monthly group does not create session charges', function () {
    $group = chargesTestGroup();
    $enrollment = chargesTestEnroll($group, enrollment: ['started_at' => today()->subMonth()->toDateString()]);
    $session = $group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);

    app(MarkAttendance::class)->handle($session, $enrollment->student, AttendanceStatus::PRESENT, $this->owner);

    expect(Charge::query()->count())->toBe(0);
});
