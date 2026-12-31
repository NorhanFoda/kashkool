<?php

namespace Database\Seeders;

use App\Actions\Exams\SaveExam;
use App\Actions\Exams\SaveExamQuestion;
use App\Actions\Exams\SaveGrades;
use App\Actions\Groups\SaveGroup;
use App\Actions\Messages\PrepareRecentAttendanceMessages;
use App\Actions\Payments\GenerateMonthlyCharges;
use App\Actions\Payments\GenerateSessionCharges;
use App\Actions\Payments\RecordPayment;
use App\Enums\AttendanceStatus;
use App\Enums\FeeType;
use App\Enums\PaymentMethod;
use App\Enums\SessionSource;
use App\Enums\SessionStatus;
use App\Enums\StudentStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\GroupSchedule;
use App\Models\Guardian;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * A demo center to try every screen: three groups with students, guardians, and sessions in the past
 * (held with attendance, cancelled, postponed with a makeup, and one still waiting for its attendance),
 * today and the future.
 */
class DemoCenterSeeder extends Seeder
{
    public const OWNER_EMAIL = 'owner@kashkool.test';

    /** Weeks of history the demo groups start with. */
    private const HISTORY_WEEKS = 5;

    public function run(SaveGroup $saveGroup): void
    {
        if (User::query()->where('email', self::OWNER_EMAIL)->exists()) {
            return;
        }

        $organization = Organization::factory()->create([
            'name' => 'مركز النور التعليمي',
            'phone' => '01012345678',
        ]);

        // The demo center is on a trial of the default plan (the starter plan is seeded before it).
        $defaultPlan = Plan::query()->where('is_default', true)->first();

        if ($defaultPlan !== null) {
            Subscription::factory()->trial($defaultPlan->trial_days)->create([
                'organization_id' => $organization->id,
                'plan_id' => $defaultPlan->id,
            ]);
        }

        $owner = User::factory()->create([
            'organization_id' => $organization->id,
            'name' => 'صاحب المركز',
            'email' => self::OWNER_EMAIL,
            'phone' => '01012345678',
        ]);

        User::factory()->assistant()->create([
            'organization_id' => $organization->id,
            'name' => 'مساعد المركز',
            'email' => 'assistant@kashkool.test',
            'phone' => '01112345678',
        ]);

        // Rows created through the models take their organization from the signed-in user.
        Auth::setUser($owner);

        $groups = $this->createGroups($saveGroup);
        $this->createRoster($groups, $organization->id);

        $this->createHistory($groups['math'], $owner, withMakeup: true);
        $this->createHistory($groups['science'], $owner);
        $this->createHistory($groups['arabic'], $owner, leaveLatestUnmarked: true);

        $this->createCharges($owner);
        $this->createExams($groups);

        // Absent and late students of the last 30 days already have their messages ready.
        app(PrepareRecentAttendanceMessages::class)->handle();

        Auth::forgetGuards();
    }

    /**
     * @return array<string, Group>
     */
    private function createGroups(SaveGroup $saveGroup): array
    {
        $today = Carbon::today();
        $startsOn = $today->copy()->subWeeks(self::HISTORY_WEEKS)->toDateString();

        $math = $saveGroup->handle(new Group, [
            'name' => 'رياضيات - الصف الخامس',
            'subject' => 'رياضيات',
            'level' => 'الصف الخامس',
            'fee_type' => 'monthly',
            'fee_amount' => '300',
            'due_day' => 5,
            'starts_on' => $startsOn,
            'term_months' => 3,
            'schedules' => [
                ['weekday' => 6, 'start_time' => '16:00', 'end_time' => '17:30'],
                ['weekday' => 1, 'start_time' => '16:00', 'end_time' => '17:30'],
            ],
        ]);

        $science = $saveGroup->handle(new Group, [
            'name' => 'علوم - الصف السادس',
            'subject' => 'علوم',
            'level' => 'الصف السادس',
            'fee_type' => 'per_session',
            'fee_amount' => '50',
            'due_day' => null,
            'starts_on' => $startsOn,
            'term_months' => 3,
            'schedules' => [
                ['weekday' => 0, 'start_time' => '18:00', 'end_time' => '19:00'],
                ['weekday' => 2, 'start_time' => '18:00', 'end_time' => '19:00'],
            ],
        ]);

        // Yesterday, today and tomorrow, so there is always a past, a current and an upcoming session.
        $arabic = $saveGroup->handle(new Group, [
            'name' => 'لغة عربية - الصف الرابع',
            'subject' => 'لغة عربية',
            'level' => 'الصف الرابع',
            'fee_type' => 'monthly',
            'fee_amount' => '250',
            'due_day' => 3,
            'starts_on' => $startsOn,
            'term_months' => 3,
            'schedules' => [
                ['weekday' => $today->copy()->subDay()->dayOfWeek, 'start_time' => '15:00', 'end_time' => '16:00'],
                ['weekday' => $today->dayOfWeek, 'start_time' => '15:00', 'end_time' => '16:00'],
                ['weekday' => $today->copy()->addDay()->dayOfWeek, 'start_time' => '15:00', 'end_time' => '16:00'],
            ],
        ]);

        return ['math' => $math, 'science' => $science, 'arabic' => $arabic];
    }

    /**
     * Students with their guardians, linked to the groups. Siblings share one guardian record; one student
     * is in two groups, one pays a special price, one is exempt, one is inactive and one already left.
     *
     * @param  array<string, Group>  $groups
     */
    private function createRoster(array $groups, int $organizationId): void
    {
        $today = Carbon::today();

        /** @var array<string, list<array{string, string, string}>> $guardiansOf Name, local phone, relation. */
        $guardiansOf = [
            'أحمد محمود' => [['محمود السيد', '01011110001', 'أب']],
            'ريم محمود' => [['محمود السيد', '01011110001', 'أب']],
            'سارة علي' => [['علي حسن', '01022220001', 'أب'], ['منى فؤاد', '01122220002', 'أم']],
            'يوسف إبراهيم' => [['إبراهيم عبد الله', '01033330001', 'أب']],
            'مريم خالد' => [['خالد رشدي', '01044440001', 'أب']],
            'عمر حسن' => [['هالة جمال', '01255550001', 'أم']],
            'ليلى سمير' => [['سمير الشافعي', '01066660001', 'أب']],
            'هدى عادل' => [['عادل منصور', '01077770001', 'أب']],
            'كريم وائل' => [['وائل صبري', '01088880001', 'أب']],
            'نور الدين' => [['سهير عثمان', '01199990001', 'أم']],
            'منة الله فتحي' => [['فتحي زكريا', '01010100001', 'أب']],
            'آدم طارق' => [['طارق نبيل', '01011220001', 'أب']],
            'جنى مصطفى' => [['مصطفى كمال', '01022330001', 'أب']],
            'زياد أيمن' => [['أيمن فاروق', '01033440001', 'أب']],
            'سلمى ناصر' => [['ناصر عوض', '01044550001', 'أب']],
        ];

        /** @var array<string, Student> $students */
        $students = [];

        foreach ($guardiansOf as $name => $guardians) {
            $student = Student::factory()->create([
                'organization_id' => $organizationId,
                'name' => $name,
                'status' => $name === 'نور الدين' ? StudentStatus::INACTIVE : StudentStatus::ACTIVE,
            ]);

            foreach ($guardians as $position => [$guardianName, $phone, $relation]) {
                $guardian = Guardian::query()->firstOrCreate(
                    ['phone' => Guardian::toE164($phone)],
                    ['name' => $guardianName, 'relation' => $relation],
                );

                $student->guardians()->attach($guardian->id, ['is_primary' => $position === 0]);
            }

            $students[$name] = $student;
        }

        // The guardian of a student who left the center asked not to be messaged.
        Guardian::query()->where('phone', Guardian::toE164('01010100001'))->update(['opted_out_at' => now()]);

        /** @var list<array{group: string, student: string, joined?: int, left?: int, fee?: int}> $enrollments Days ago; fee in piasters. */
        $enrollments = [
            ['group' => 'math', 'student' => 'أحمد محمود'],
            ['group' => 'math', 'student' => 'سارة علي'],
            ['group' => 'math', 'student' => 'يوسف إبراهيم'],
            ['group' => 'math', 'student' => 'مريم خالد'],
            ['group' => 'math', 'student' => 'عمر حسن', 'fee' => 25000],
            ['group' => 'math', 'student' => 'ليلى سمير', 'fee' => 0],
            ['group' => 'science', 'student' => 'يوسف إبراهيم'],
            ['group' => 'science', 'student' => 'هدى عادل'],
            ['group' => 'science', 'student' => 'كريم وائل', 'joined' => 14],
            ['group' => 'science', 'student' => 'نور الدين'],
            ['group' => 'science', 'student' => 'منة الله فتحي', 'left' => 10],
            ['group' => 'arabic', 'student' => 'ريم محمود'],
            ['group' => 'arabic', 'student' => 'آدم طارق'],
            ['group' => 'arabic', 'student' => 'جنى مصطفى'],
            ['group' => 'arabic', 'student' => 'زياد أيمن'],
            ['group' => 'arabic', 'student' => 'سلمى ناصر'],
        ];

        foreach ($enrollments as $row) {
            $group = $groups[$row['group']];

            Enrollment::query()->create([
                'student_id' => $students[$row['student']]->id,
                'group_id' => $group->id,
                'started_at' => isset($row['joined'])
                    ? $today->copy()->subDays($row['joined'])->toDateString()
                    : $group->starts_on->toDateString(),
                'ended_at' => isset($row['left']) ? $today->copy()->subDays($row['left'])->toDateString() : null,
                'custom_fee' => $row['fee'] ?? null,
            ]);
        }
    }

    /**
     * The sessions of the group from its first day up to yesterday. Most were held with attendance; every
     * fifth was cancelled; with $withMakeup the third was postponed and replaced by a makeup the day after.
     * With $leaveLatestUnmarked the latest one has no attendance yet, so it can be tried.
     * (Generated sessions start from today, so the past ones are created here.)
     */
    private function createHistory(Group $group, User $owner, bool $withMakeup = false, bool $leaveLatestUnmarked = false): void
    {
        $enrollments = $group->enrollments()->with('student')->get();

        /** @var Collection<int, GroupSchedule> $schedules */
        $schedules = $group->schedules()->get();
        $slots = $schedules->groupBy('weekday');

        /** @var list<array{Carbon, GroupSchedule}> $planned */
        $planned = [];

        foreach (CarbonPeriod::create($group->starts_on->toDateString(), Carbon::yesterday()->toDateString()) as $day) {
            foreach ($slots->get($day->dayOfWeek, []) as $slot) {
                $planned[] = [Carbon::instance($day), $slot];
            }
        }

        $total = count($planned);

        foreach ($planned as $position => [$day, $slot]) {
            $number = $position + 1;

            $status = match (true) {
                $leaveLatestUnmarked && $number === $total => SessionStatus::SCHEDULED,
                $withMakeup && $number === 3 => SessionStatus::MOVED,
                $number % 5 === 0 => SessionStatus::CANCELLED,
                default => SessionStatus::HELD,
            };

            $session = $this->createSession($group, $day, $slot, $status);

            if ($status === SessionStatus::HELD) {
                $this->recordAttendance($session, $enrollments, $number, $owner);
            }

            if ($status === SessionStatus::MOVED) {
                $makeup = $this->createSession($group, $day->copy()->addDay(), $slot, SessionStatus::HELD, $session);
                $this->recordAttendance($makeup, $enrollments, $number, $owner);
            }
        }
    }

    private function createSession(Group $group, Carbon $day, GroupSchedule $slot, SessionStatus $status, ?ClassSession $replaces = null): ClassSession
    {
        return ClassSession::query()->create([
            'group_id' => $group->id,
            'date' => $day->toDateString(),
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'status' => $status,
            'source' => $replaces === null ? SessionSource::SCHEDULED : SessionSource::MAKEUP,
            'rescheduled_from_id' => $replaces?->id,
        ]);
    }

    /**
     * Attendance for the active students enrolled on the session's day: mostly present, some absent or late.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     */
    private function recordAttendance(ClassSession $session, Collection $enrollments, int $number, User $owner): void
    {
        $now = now();
        $rows = [];

        foreach ($enrollments as $enrollment) {
            $enrolled = $enrollment->started_at->lte($session->date)
                && ($enrollment->ended_at === null || $enrollment->ended_at->gte($session->date));

            if (! $enrolled || $enrollment->student->status !== StudentStatus::ACTIVE) {
                continue;
            }

            $pick = ($enrollment->student_id + $number) % 7;

            $rows[] = [
                'organization_id' => $session->organization_id,
                'class_session_id' => $session->id,
                'student_id' => $enrollment->student_id,
                'status' => match (true) {
                    $pick === 0 => AttendanceStatus::ABSENT->value,
                    $pick === 3 => AttendanceStatus::LATE->value,
                    default => AttendanceStatus::PRESENT->value,
                },
                'noted_by' => $owner->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            Attendance::query()->insert($rows);
        }
    }

    /**
     * Fees of the last three months and of every attended session, with a few payments: one in full, one
     * partial, one with a discount. The rest stay unpaid so the screen has something to collect.
     */
    private function createCharges(User $owner): void
    {
        $monthly = app(GenerateMonthlyCharges::class);

        foreach ([2, 1, 0] as $monthsBack) {
            $monthly->handle(Carbon::today()->subMonthsNoOverflow($monthsBack)->endOfMonth(), $owner->organization_id);
        }

        $sessionCharges = app(GenerateSessionCharges::class);

        ClassSession::query()
            ->whereHas('group', fn ($group) => $group->where('fee_type', FeeType::PER_SESSION))
            ->whereHas('attendances')
            ->each(fn (ClassSession $session) => $sessionCharges->handle($session));

        $recordPayment = app(RecordPayment::class);
        $charges = Charge::query()->orderBy('id')->get();

        foreach ($charges->values() as $position => $charge) {
            $paidAt = $charge->due_date->copy()->subDays(2)->min(now());

            match ($position % 7) {
                0 => $recordPayment->handle($charge, $charge->amount, 0, PaymentMethod::CASH, $paidAt, $owner),
                1 => $recordPayment->handle($charge, intdiv($charge->amount, 2), 0, PaymentMethod::E_WALLET, $paidAt, $owner),
                2 => $recordPayment->handle($charge, $charge->amount - 2000, 2000, PaymentMethod::BANK_TRANSFER, $paidAt, $owner),
                default => null,
            };
        }
    }

    /**
     * One exam ten days ago for every group, graded for most students. Every fifth student did not sit it, so
     * the grade list shows an empty score, and the graded students already have their grade messages ready.
     *
     * @param  array<string, Group>  $groups
     */
    private function createExams(array $groups): void
    {
        $saveExam = app(SaveExam::class);
        $saveGrades = app(SaveGrades::class);
        $saveQuestion = app(SaveExamQuestion::class);

        foreach ($groups as $group) {
            $exam = $saveExam->handle(new Exam, [
                'group_id' => $group->id,
                'title' => 'امتحان الشهر',
                'date' => Carbon::today()->subDays(10)->toDateString(),
                'max_score' => 20,
            ]);

            // A short paper (5 + 5 + 10 points) so the print page has something to show.
            $questions = [
                ['<p><strong>اختار الإجابة الصحيحة:</strong> ناتج ٧ × ٨ يساوي؟</p>', '<ol><li>٤٨</li><li>٥٦</li><li>٦٣</li></ol>', '5'],
                ['<p>اكتب تعريف <u>'.$group->subject.'</u> بجملة واحدة.</p>', null, '5'],
                ['<p>اشرح بالتفصيل مع مثال:</p>', '<ul><li>الفكرة الأساسية</li><li>مثال من عندك</li></ul>', '10'],
            ];

            foreach ($questions as [$question, $answer, $points]) {
                $saveQuestion->handle($exam, new ExamQuestion, ['question' => $question, 'answer' => $answer, 'points' => $points]);
            }

            $scores = [];

            foreach (Student::query()->onRosterOfExam($exam)->orderBy('name')->get()->values() as $position => $student) {
                $scores[$student->id] = $position % 5 === 4 ? null : 20 - ($position * 3 % 9);
            }

            $saveGrades->handle($exam, $scores);
        }
    }
}
