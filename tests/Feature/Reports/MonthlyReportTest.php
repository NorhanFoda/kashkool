<?php

use App\Enums\AttendanceStatus;
use App\Enums\ChargeKind;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Exams/helpers.php';

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->actingAs($this->owner);
    $this->group = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Math']);
    $this->slot = 0;
    $this->receipt = 0;
});

function reportsTestSession(Group $group, string $date): int
{
    // A group has one session per date and start time, so every session gets its own minute.
    $slot = ++test()->slot;

    return $group->classSessions()->create([
        'date' => $date,
        'start_time' => sprintf('%02d:%02d:00', 6 + intdiv($slot, 60), $slot % 60),
        'end_time' => '23:00:00',
    ])->id;
}

function reportsTestAttend(Student $student, string $date, AttendanceStatus $status): void
{
    Attendance::create(['class_session_id' => reportsTestSession(test()->group, $date), 'student_id' => $student->id, 'status' => $status]);
}

function reportsTestCharge(Student $student, int $amount, string $dueDate, string $period = '2026-11-01'): Charge
{
    $enrollment = Enrollment::query()->where('student_id', $student->id)->firstOrFail();

    return Charge::create([
        'enrollment_id' => $enrollment->id,
        'kind' => ChargeKind::MONTHLY,
        'period' => $period,
        'amount' => $amount,
        'due_date' => $dueDate,
    ]);
}

function reportsTestPay(Charge $charge, int $amount, string $paidAt): void
{
    Payment::create([
        'charge_id' => $charge->id,
        'amount' => $amount,
        'discount' => 0,
        'method' => PaymentMethod::CASH,
        'receipt_no' => 'R-'.++test()->receipt,
        'paid_at' => $paidAt,
    ]);
}

/**
 * Omar with a full November: 2 present, 1 late, 1 absent, 100 paid of 300 due, one exam graded 18 of 20.
 * Things from other months are there too and must not count.
 */
function reportsTestOmar(): Student
{
    $omar = examsTestStudent(test()->group, 'Omar');

    reportsTestAttend($omar, '2026-11-03', AttendanceStatus::PRESENT);
    reportsTestAttend($omar, '2026-11-10', AttendanceStatus::PRESENT);
    reportsTestAttend($omar, '2026-11-17', AttendanceStatus::LATE);
    reportsTestAttend($omar, '2026-11-24', AttendanceStatus::ABSENT);
    reportsTestAttend($omar, '2026-10-27', AttendanceStatus::ABSENT);
    reportsTestAttend($omar, '2026-12-01', AttendanceStatus::ABSENT);

    $charge = reportsTestCharge($omar, 30000, '2026-11-10');
    reportsTestPay($charge, 10000, '2026-11-05 10:00:00');
    reportsTestPay($charge, 5000, '2026-10-25 10:00:00');
    reportsTestPay($charge, 7000, '2026-12-02 10:00:00');
    reportsTestCharge($omar, 30000, '2026-12-10', '2026-12-01');

    $exam = examsTestExam(test()->group, ['title' => 'Midterm', 'date' => '2026-11-12', 'max_score' => 20]);
    examsTestGrade($exam, $omar, 18);
    examsTestGrade(examsTestExam(test()->group, ['title' => 'October quiz', 'date' => '2026-10-20', 'max_score' => 10]), $omar, 9);

    return $omar;
}

function reportsTestNovember(): Carbon
{
    return Carbon::create(2026, 11, 1);
}

/**
 * @param  array<string, mixed>  $query
 * @return list<string>
 */
function reportsTestNames(array $query): array
{
    $names = [];

    test()->get(route('reports.index', ['month' => '2026-11', ...$query]))->assertInertia(function (Assert $page) use (&$names): void {
        $page->where('students.data', function ($rows) use (&$names): bool {
            $names = collect($rows)->pluck('name')->all();

            return true;
        });
    });

    return $names;
}

test('the report shows the figures of the chosen month only', function () {
    reportsTestOmar();

    $this->get(route('reports.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->component('reports/Index')
        ->where('filters.month', '2026-11')
        ->where('monthLabel', reportsTestNovember()->locale('ar')->translatedFormat('F Y'))
        ->has('students.data', 1)
        ->where('students.data.0.name', 'Omar')
        ->where('students.data.0.present', 2)
        ->where('students.data.0.late', 1)
        ->where('students.data.0.absent', 1)
        ->where('students.data.0.paid', 100)
        // 300 due by the end of November, minus everything paid on it so far (100 + 50 + 70); the December charge
        // is not due yet.
        ->where('students.data.0.balance', 80)
        ->where('students.data.0.grades', [['title' => 'Midterm', 'date' => '2026-11-12', 'score' => '18', 'max' => 20]])
        ->where('students.data.0.messages', 0)
        ->where('students.data.0.guardians_count', 1));
});

test('a month without data shows zeros and no grades', function () {
    reportsTestOmar();

    $this->get(route('reports.index', ['month' => '2026-09']))->assertInertia(fn (Assert $page) => $page
        ->where('students.data.0.present', 0)
        ->where('students.data.0.absent', 0)
        ->where('students.data.0.paid', 0)
        ->where('students.data.0.balance', 0)
        ->where('students.data.0.grades', []));
});

test('without a month the report is about this month', function () {
    $this->get(route('reports.index'))->assertInertia(fn (Assert $page) => $page->where('filters.month', today()->format('Y-m')));
});

test('a wrong month is refused', function () {
    $this->get(route('reports.index', ['month' => '2026-13']))->assertSessionHasErrors('month');
});

test('only active students of this center are listed and a group can be chosen', function () {
    examsTestStudent($this->group, 'Omar');
    examsTestStudent($this->group, 'Stopped', ['status' => StudentStatus::INACTIVE]);
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Science']);
    examsTestStudent($other, 'Laila');
    $foreign = Organization::factory()->create();
    Student::factory()->create(['organization_id' => $foreign->id, 'name' => 'Stranger']);

    expect(reportsTestNames([]))->toBe(['Laila', 'Omar'])
        ->and(reportsTestNames(['group_id' => $other->id]))->toBe(['Laila']);
});

test('a student who left before the month is not on that group report', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    Enrollment::query()->where('student_id', $omar->id)->update(['ended_at' => '2026-09-30']);

    $this->get(route('reports.index', ['month' => '2026-11', 'group_id' => $this->group->id]))->assertInertia(fn (Assert $page) => $page->has('students.data', 0));
    $this->get(route('reports.index', ['month' => '2026-09', 'group_id' => $this->group->id]))->assertInertia(fn (Assert $page) => $page->has('students.data', 1));
});

test('preparing a student creates one message per guardian with the figures of the month', function () {
    $omar = reportsTestOmar();
    $omar->guardians()->attach(Guardian::factory()->create(['organization_id' => $this->owner->organization_id, 'phone' => Guardian::toE164('01099999999')])->id);

    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11'])->assertRedirect();

    $messages = Message::query()->where('type', MessageType::MONTHLY_REPORT)->get();

    expect($messages)->toHaveCount(2)
        ->and($messages->pluck('status')->unique()->all())->toBe([MessageStatus::PREPARED])
        ->and($messages->first()->period->toDateString())->toBe('2026-11-01')
        ->and($messages->first()->organization_id)->toBe($this->owner->organization_id)
        ->and($messages->first()->body)
        ->toContain('Omar')
        ->toContain(reportsTestNovember()->locale('ar')->translatedFormat('F Y'))
        ->toContain('2 حصة حضور، 1 تأخير، 1 غياب')
        ->toContain('المدفوع في الشهر: 100 جنيه، والمتبقي: 80 جنيه')
        ->toContain('- Midterm: 18 من 20');
});

test('preparing again never doubles a message and a student without exams says so', function () {
    $laila = examsTestStudent($this->group, 'Laila');
    $url = route('reports.students.messages.store', $laila);

    $this->post($url, ['month' => '2026-11']);
    $this->post($url, ['month' => '2026-11']);

    expect(Message::query()->count())->toBe(1)
        ->and(Message::query()->first()->body)->toContain('مفيش امتحانات الشهر ده.');

    $this->post($url, ['month' => '2026-10']);

    expect(Message::query()->count())->toBe(2);
});

test('an unopened message follows the new figures but an edited or opened one is left alone', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $laila = examsTestStudent($this->group, 'Laila');
    $sara = examsTestStudent($this->group, 'Sara');

    foreach ([$omar, $laila, $sara] as $student) {
        $this->post(route('reports.students.messages.store', $student), ['month' => '2026-11']);
    }

    $edited = Message::query()->where('student_id', $laila->id)->sole();
    $this->patch(route('messages.body.update', $edited), ['body' => 'My own note']);
    Message::query()->where('student_id', $sara->id)->update(['status' => MessageStatus::OPENED]);
    $openedBody = Message::query()->where('student_id', $sara->id)->value('body');

    foreach ([$omar, $laila, $sara] as $student) {
        reportsTestAttend($student, '2026-11-05', AttendanceStatus::ABSENT);
        $this->post(route('reports.students.messages.store', $student), ['month' => '2026-11']);
    }

    expect(Message::query()->where('student_id', $omar->id)->value('body'))->toContain('0 حصة حضور، 0 تأخير، 1 غياب')
        ->and(Message::query()->where('student_id', $laila->id)->value('body'))->toBe('My own note')
        ->and(Message::query()->where('student_id', $sara->id)->value('body'))->toBe($openedBody);
});

test('a guardian who opted out gets a skipped row and it is not counted as prepared', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $omar->guardians()->first()->update(['opted_out_at' => now()]);

    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11'])->assertRedirect();

    expect(Message::query()->sole()->status)->toBe(MessageStatus::SKIPPED);
});

test('preparing everyone prepares the students of the chosen group only', function () {
    examsTestStudent($this->group, 'Omar');
    $other = Group::factory()->create(['organization_id' => $this->owner->organization_id, 'name' => 'Science']);
    examsTestStudent($other, 'Laila');

    $this->post(route('reports.messages.store'), ['month' => '2026-11', 'group_id' => $this->group->id])->assertRedirect();

    expect(Message::query()->count())->toBe(1)
        ->and(Message::query()->sole()->student->name)->toBe('Omar');

    $this->post(route('reports.messages.store'), ['month' => '2026-11'])->assertRedirect();

    expect(Message::query()->count())->toBe(2);
});

test('nothing is prepared when the center switched monthly reports off', function () {
    Organization::query()->whereKey($this->owner->organization_id)->update(['settings' => json_encode(['notifications' => ['monthly_report' => false]])]);
    $omar = examsTestStudent($this->group, 'Omar');

    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11'])->assertRedirect();

    expect(Message::query()->count())->toBe(0);
});

test('a report message can be rewritten and put back to the text the figures give', function () {
    $omar = reportsTestOmar();
    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11']);
    $message = Message::query()->sole();
    $original = $message->body;

    $this->patch(route('messages.body.update', $message), ['body' => $original."\nملاحظة: ممتاز"])->assertSessionHasNoErrors();

    expect($message->refresh()->body_edited)->toBeTrue();

    $this->delete(route('messages.body.destroy', $message))->assertRedirect();

    expect($message->refresh()->body)->toBe($original)
        ->and($message->body_edited)->toBeFalse();
});

test('the message log can show only monthly reports', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11']);

    $this->get(route('messages.index', ['type' => 'monthly_report']))->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 1)
        ->where('messages.data.0.type', 'monthly_report'));
    $this->get(route('messages.index', ['type' => 'grade']))->assertInertia(fn (Assert $page) => $page->has('messages.data', 0));
});

test('the report page shows how many messages are ready for the month', function () {
    $omar = examsTestStudent($this->group, 'Omar');
    $this->post(route('reports.students.messages.store', $omar), ['month' => '2026-11']);

    $this->get(route('reports.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page->where('students.data.0.messages', 1));
    $this->get(route('reports.index', ['month' => '2026-10']))->assertInertia(fn (Assert $page) => $page->where('students.data.0.messages', 0));
});

test('a student of another center cannot be prepared and guests are sent to log in', function () {
    $foreign = Student::factory()->create(['organization_id' => Organization::factory()->create()->id]);

    $this->post(route('reports.students.messages.store', $foreign), ['month' => '2026-11'])->assertNotFound();

    app('auth')->forgetGuards();

    $this->get(route('reports.index'))->assertRedirect(route('login'));
});
