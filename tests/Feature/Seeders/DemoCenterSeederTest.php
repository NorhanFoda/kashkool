<?php

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Grade;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Student;
use Database\Seeders\DemoCenterSeeder;

beforeEach(function () {
    $this->seed(DemoCenterSeeder::class);
});

test('every demo group has past, current and upcoming sessions', function () {
    expect(Group::count())->toBe(3);

    foreach (Group::all() as $group) {
        $sessions = ClassSession::where('group_id', $group->id);

        expect((clone $sessions)->where('date', '<', today()->toDateString())->count())->toBeGreaterThan(0)
            ->and((clone $sessions)->where('date', '>', today()->toDateString())->count())->toBeGreaterThan(0);
    }

    expect(ClassSession::where('date', today()->toDateString())->count())->toBeGreaterThan(0);
});

test('past sessions come in every status and attendance matches them', function () {
    expect(ClassSession::where('status', SessionStatus::HELD)->count())->toBeGreaterThan(0)
        ->and(ClassSession::where('status', SessionStatus::CANCELLED)->count())->toBeGreaterThan(0)
        ->and(ClassSession::where('status', SessionStatus::MOVED)->count())->toBe(1);

    foreach (ClassSession::where('status', SessionStatus::HELD)->withCount('attendances')->get() as $session) {
        expect($session->attendances_count)->toBeGreaterThan(0);
    }

    foreach (ClassSession::whereIn('status', [SessionStatus::CANCELLED, SessionStatus::MOVED])->withCount('attendances')->get() as $session) {
        expect($session->attendances_count)->toBe(0);
    }

    $unmarked = ClassSession::where('status', SessionStatus::SCHEDULED)
        ->where('date', '<', today()->toDateString())
        ->withCount('attendances')
        ->get();

    expect($unmarked)->toHaveCount(1)->and($unmarked->first()->attendances_count)->toBe(0);
});

test('the postponed session has a makeup that was held', function () {
    $moved = ClassSession::where('status', SessionStatus::MOVED)->firstOrFail();
    $makeup = $moved->makeup;

    expect($makeup)->not->toBeNull()
        ->and($makeup->source)->toBe(SessionSource::MAKEUP)
        ->and($makeup->status)->toBe(SessionStatus::HELD)
        ->and($makeup->attendances()->count())->toBeGreaterThan(0);
});

test('only students enrolled on the day have attendance', function () {
    foreach (Attendance::with('classSession')->get() as $attendance) {
        $enrollment = Enrollment::where('student_id', $attendance->student_id)
            ->where('group_id', $attendance->classSession->group_id)
            ->firstOrFail();

        expect($enrollment->started_at->lte($attendance->classSession->date))->toBeTrue();

        if ($enrollment->ended_at !== null) {
            expect($enrollment->ended_at->gte($attendance->classSession->date))->toBeTrue();
        }
    }

    expect(Student::where('status', StudentStatus::INACTIVE)->firstOrFail()->id)
        ->not->toBeIn(Attendance::pluck('student_id')->all());
});

test('students have guardians with one primary and siblings share a guardian', function () {
    foreach (Student::with('guardians')->get() as $student) {
        expect($student->guardians->count())->toBeGreaterThan(0)
            ->and($student->guardians->filter(fn ($guardian) => $guardian->pivot->is_primary)->count())->toBe(1);
    }

    expect(Guardian::withCount('students')->get()->max('students_count'))->toBe(2)
        ->and(Guardian::whereNotNull('opted_out_at')->count())->toBe(1);

    foreach (Guardian::pluck('phone') as $phone) {
        expect($phone)->toMatch('/^\+201[0125]\d{8}$/');
    }
});

test('each group has active students, and the roster covers special cases', function () {
    foreach (Group::all() as $group) {
        expect(Enrollment::where('group_id', $group->id)->whereNull('ended_at')->count())->toBeGreaterThanOrEqual(3);
    }

    expect(Enrollment::where('custom_fee', 0)->count())->toBe(1)
        ->and(Enrollment::where('custom_fee', 25000)->count())->toBe(1)
        ->and(Enrollment::whereNotNull('ended_at')->count())->toBe(1)
        ->and(Student::has('activeGroups', '>=', 2)->count())->toBe(1);
});

test('seeding twice changes nothing', function () {
    $counts = fn (): array => [Group::count(), Student::count(), ClassSession::count(), Attendance::count()];
    $before = $counts();

    $this->seed(DemoCenterSeeder::class);

    expect($counts())->toBe($before);
});

test('the demo center already has messages ready for its absent and late students', function () {
    expect(Message::count())->toBeGreaterThan(0)
        ->and(Message::where('status', MessageStatus::PREPARED)->count())->toBeGreaterThan(0);
});

test('the demo center has fees to collect: unpaid, partly paid and paid, each payment with its own receipt', function () {
    $payments = Payment::query()->withoutGlobalScopes()->get();

    expect(Charge::query()->withoutGlobalScopes()->count())->toBeGreaterThan(0)
        ->and(Charge::query()->withoutGlobalScopes()->unsettled()->count())->toBeGreaterThan(0)
        ->and(Charge::query()->withoutGlobalScopes()->settled()->count())->toBeGreaterThan(0)
        ->and($payments->count())->toBeGreaterThan(0)
        ->and($payments->pluck('receipt_no')->unique()->count())->toBe($payments->count());
});

test('every demo group has an exam with grades, some students without one, and grade messages ready', function () {
    expect(Exam::query()->withoutGlobalScopes()->count())->toBe(3);

    foreach (Exam::query()->withoutGlobalScopes()->withCount('grades')->get() as $exam) {
        expect($exam->grades_count)->toBeGreaterThan(0)
            ->and(Grade::query()->withoutGlobalScopes()->where('exam_id', $exam->id)->where('score', '>', $exam->max_score)->count())->toBe(0);
    }

    expect(Message::where('type', MessageType::GRADE)->count())->toBeGreaterThan(0);
});

test('every demo exam has a short paper whose points add up to its maximum score', function () {
    foreach (Exam::query()->withoutGlobalScopes()->get() as $exam) {
        $questions = ExamQuestion::query()->withoutGlobalScopes()->where('exam_id', $exam->id)->orderBy('position')->get();

        expect($questions)->toHaveCount(3)
            ->and($questions->pluck('position')->all())->toBe([1, 2, 3])
            ->and((float) $questions->sum('points'))->toBe((float) $exam->max_score);
    }
});
