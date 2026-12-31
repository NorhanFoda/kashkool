<?php

use App\Enums\AttendanceStatus;
use App\Enums\ChargeKind;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->receipt = 0;
    $this->slot = 0;
});

function dashboardTestStudent(string $name = 'Omar', StudentStatus $status = StudentStatus::ACTIVE): Student
{
    $student = Student::factory()->create(['organization_id' => test()->owner->organization_id, 'name' => $name, 'status' => $status]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => test()->group->id, 'started_at' => today()->subYear()->toDateString()]);

    return $student;
}

function dashboardTestCharge(Student $student, int $amount, int $dueInDays): Charge
{
    $enrollment = Enrollment::query()->where('student_id', $student->id)->firstOrFail();

    return Charge::create([
        'enrollment_id' => $enrollment->id,
        'kind' => ChargeKind::MONTHLY,
        'period' => today()->startOfMonth()->toDateString(),
        'amount' => $amount,
        'due_date' => today()->addDays($dueInDays)->toDateString(),
    ]);
}

function dashboardTestPay(Charge $charge, int $amount, string $paidAt, int $discount = 0): Payment
{
    return Payment::create([
        'charge_id' => $charge->id,
        'amount' => $amount,
        'discount' => $discount,
        'method' => PaymentMethod::CASH,
        'receipt_no' => 'R-'.++test()->receipt,
        'paid_at' => $paidAt,
    ]);
}

function dashboardTestAbsences(Student $student, int $count, int $daysAgo = 2, AttendanceStatus $status = AttendanceStatus::ABSENT): void
{
    foreach (range(1, $count) as $i) {
        // A group has one session per date and start time, so every session gets its own minute.
        $slot = ++test()->slot;

        $session = test()->group->classSessions()->create([
            'date' => today()->subDays($daysAgo + $i)->toDateString(),
            'start_time' => sprintf('%02d:%02d:00', 6 + intdiv($slot, 60), $slot % 60),
            'end_time' => '23:00:00',
        ]);

        Attendance::create(['class_session_id' => $session->id, 'student_id' => $student->id, 'status' => $status]);
    }
}

test('the dashboard of an empty center shows zeros and empty lists', function () {
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('collected', 0)
        ->where('overdue.total', 0)
        ->where('overdue.count', 0)
        ->where('studentsCount', 0)
        ->has('sessions', 0)
        ->has('absentees', 0));
});

test('collected counts only this month payments, without discounts', function () {
    $this->travelTo(now()->startOfMonth()->addDays(14));
    $charge = dashboardTestCharge(dashboardTestStudent(), 50000, 5);

    dashboardTestPay($charge, 10000, now()->toDateTimeString(), discount: 5000);
    dashboardTestPay($charge, 20000, now()->startOfMonth()->toDateTimeString());
    dashboardTestPay($charge, 99900, now()->subMonth()->endOfMonth()->toDateTimeString());

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('collected', 300));
});

test('collected does not include another center', function () {
    $other = Organization::factory()->withTrial(3650)->create();
    $mine = dashboardTestCharge(dashboardTestStudent(), 10000, 5);
    dashboardTestPay($mine, 10000, now()->toDateTimeString());

    $this->actingAs(User::factory()->create(['organization_id' => $other->id]));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('collected', 0)->where('studentsCount', 0));
});

test('overdue shows the balance and the number of late charges', function () {
    $omar = dashboardTestStudent();
    $late = dashboardTestCharge($omar, 30000, -3);
    dashboardTestPay($late, 10000, now()->toDateTimeString());
    dashboardTestCharge(dashboardTestStudent('Salma'), 20000, -10);
    dashboardTestCharge(dashboardTestStudent('Ali'), 90000, 4);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('overdue.total', 400)
        ->where('overdue.count', 2));
});

test('the students card counts active students only', function () {
    dashboardTestStudent('A');
    dashboardTestStudent('B');
    dashboardTestStudent('C', StudentStatus::INACTIVE);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('studentsCount', 2));
});

test('today sessions are listed with the group name, earliest first', function () {
    $this->group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '18:00:00', 'end_time' => '19:00:00']);
    $this->group->classSessions()->create(['date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00']);
    $this->group->classSessions()->create(['date' => today()->addDay()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00']);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('sessions', 2)
        ->where('sessions.0.start_time', '10:00')
        ->where('sessions.1.start_time', '18:00')
        ->where('sessions.0.group_name', 'Math'));
});

test('frequent absentees need three absences in the last thirty days, the most absent first', function () {
    $most = dashboardTestStudent('Most');
    $three = dashboardTestStudent('Three');
    $two = dashboardTestStudent('Two');
    $late = dashboardTestStudent('Late only');
    dashboardTestAbsences($most, 5);
    dashboardTestAbsences($three, 3, daysAgo: 6);
    dashboardTestAbsences($two, 2);
    dashboardTestAbsences($late, 4, daysAgo: 12, status: AttendanceStatus::LATE);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('absentees', 2)
        ->where('absentees.0.name', 'Most')
        ->where('absentees.0.absences', 5)
        ->where('absentees.1.name', 'Three')
        ->where('absentees.1.absences', 3)
        ->where('absenteeRule.days', 30)
        ->where('absenteeRule.min', 3));
});

test('old absences and stopped students are not frequent absentees', function () {
    $old = dashboardTestStudent('Old');
    $stopped = dashboardTestStudent('Stopped', StudentStatus::INACTIVE);
    dashboardTestAbsences($old, 4, daysAgo: 40);
    dashboardTestAbsences($stopped, 4);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->has('absentees', 0));
});

test('only the five most absent students are listed', function () {
    foreach (range(1, 7) as $n) {
        dashboardTestAbsences(dashboardTestStudent('S'.$n), 2 + $n);
    }

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('absentees', 5)
        ->where('absentees.0.name', 'S7'));
});

test('figures update right after a payment and an absence are recorded', function () {
    $student = dashboardTestStudent();
    $charge = dashboardTestCharge($student, 30000, -2);
    dashboardTestAbsences($student, 2);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('collected', 0)->where('overdue.total', 300)->has('absentees', 0));

    dashboardTestPay($charge, 30000, now()->toDateTimeString());
    dashboardTestAbsences($student, 1, daysAgo: 20);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('collected', 300)->where('overdue.total', 0)->has('absentees', 1));
});
